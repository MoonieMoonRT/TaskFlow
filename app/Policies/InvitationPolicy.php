<?php

namespace App\Policies;

use App\Enums\InvitationStatus;
use App\Models\Invitation;
use App\Models\User;

class InvitationPolicy
{
    public function respond(User $user, Invitation $invitation): bool
    {
        return (int) $invitation->invitee_id === (int) $user->id && $invitation->isPending();
    }

    public function cancel(User $user, Invitation $invitation): bool
    {
        $invitation->loadMissing('project');

        return $invitation->project->isOwner($user)
            && $invitation->status === InvitationStatus::Pending;
    }
}
