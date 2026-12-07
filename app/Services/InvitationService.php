<?php

namespace App\Services;

use App\Enums\InvitationStatus;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\User;
use App\Notifications\InvitationRespondedNotification;
use App\Notifications\ProjectInvitationNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvitationService
{
    public function __construct(public ActivityLogger $activityLogger) {}

    public function inviteByPublicId(Project $project, User $inviter, string $publicId): Invitation
    {
        $normalized = strtoupper(trim($publicId));
        $invitee = User::where('public_id', $normalized)->first();

        if ($invitee === null) {
            throw ValidationException::withMessages([
                'public_id' => 'No user found with that Public User ID.',
            ]);
        }

        if ((int) $invitee->id === (int) $inviter->id) {
            throw ValidationException::withMessages([
                'public_id' => 'You cannot invite yourself to a project.',
            ]);
        }

        $invitation = DB::transaction(function () use ($project, $inviter, $invitee): Invitation {
            if ($project->hasMember($invitee)) {
                throw ValidationException::withMessages([
                    'public_id' => 'This user is already a member of the project.',
                ]);
            }

            $duplicatePending = Invitation::where('project_id', $project->id)
                ->where('invitee_id', $invitee->id)
                ->where('status', InvitationStatus::Pending->value)
                ->lockForUpdate()
                ->exists();

            if ($duplicatePending) {
                throw ValidationException::withMessages([
                    'public_id' => 'A pending invitation already exists for this user.',
                ]);
            }

            $invitation = Invitation::create([
                'project_id' => $project->id,
                'inviter_id' => $inviter->id,
                'invitee_id' => $invitee->id,
                'status' => InvitationStatus::Pending->value,
                'expires_at' => now()->addDays(14),
            ]);

            $this->activityLogger->logProject(
                $project,
                $inviter,
                'invitation_sent',
                "{$inviter->name} invited {$invitee->name} ({$invitee->public_id}) to the project."
            );

            return $invitation;
        });

        $invitee->notify(new ProjectInvitationNotification($invitation));

        return $invitation;
    }

    public function accept(Invitation $invitation, User $actor): void
    {
        $invitation->loadMissing(['project', 'inviter']);

        DB::transaction(function () use ($invitation, $actor): void {
            $locked = Invitation::whereKey($invitation->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isPending()) {
                throw ValidationException::withMessages([
                    'invitation' => 'This invitation is no longer pending.',
                ]);
            }

            $locked->update([
                'status' => InvitationStatus::Accepted->value,
                'responded_at' => now(),
            ]);

            $locked->project->members()->syncWithoutDetaching([
                $actor->id => ['joined_at' => now()],
            ]);

            $this->activityLogger->logProject(
                $locked->project,
                $actor,
                'invitation_accepted',
                "{$actor->name} accepted the invitation and joined the project."
            );
        });

        $invitation->refresh();
        $invitation->inviter->notify(new InvitationRespondedNotification($invitation));
    }

    public function decline(Invitation $invitation, User $actor): void
    {
        $invitation->loadMissing(['project', 'inviter']);

        DB::transaction(function () use ($invitation, $actor): void {
            $locked = Invitation::whereKey($invitation->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isPending()) {
                throw ValidationException::withMessages([
                    'invitation' => 'This invitation is no longer pending.',
                ]);
            }

            $locked->update([
                'status' => InvitationStatus::Declined->value,
                'responded_at' => now(),
            ]);

            $this->activityLogger->logProject(
                $locked->project,
                $actor,
                'invitation_declined',
                "{$actor->name} declined the project invitation."
            );
        });

        $invitation->refresh();
        $invitation->inviter->notify(new InvitationRespondedNotification($invitation));
    }

    public function cancel(Invitation $invitation, User $actor): void
    {
        $invitation->loadMissing(['project', 'invitee']);

        DB::transaction(function () use ($invitation, $actor): void {
            $locked = Invitation::whereKey($invitation->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== InvitationStatus::Pending) {
                throw ValidationException::withMessages([
                    'invitation' => 'Only pending invitations can be cancelled.',
                ]);
            }

            $locked->update([
                'status' => InvitationStatus::Cancelled->value,
                'responded_at' => now(),
            ]);

            $this->activityLogger->logProject(
                $locked->project,
                $actor,
                'invitation_cancelled',
                "{$actor->name} cancelled the invitation for {$locked->invitee->name}."
            );
        });
    }
}
