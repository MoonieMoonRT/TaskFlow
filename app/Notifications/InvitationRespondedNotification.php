<?php

namespace App\Notifications;

use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class InvitationRespondedNotification extends Notification
{
    use Queueable;

    public function __construct(public Invitation $invitation) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $this->invitation->loadMissing(['project', 'invitee']);
        $verb = $this->invitation->status->value === 'accepted' ? 'accepted' : 'declined';

        return [
            'event' => "invitation_{$verb}",
            'title' => 'Invitation '.ucfirst($verb),
            'message' => "{$this->invitation->invitee->name} {$verb} your invitation to \"{$this->invitation->project->name}\".",
            'url' => route('projects.members.index', $this->invitation->project_id),
            'project_id' => $this->invitation->project_id,
            'invitation_id' => $this->invitation->id,
        ];
    }
}
