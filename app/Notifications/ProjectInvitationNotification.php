<?php

namespace App\Notifications;

use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ProjectInvitationNotification extends Notification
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
        $this->invitation->loadMissing(['project', 'inviter']);

        return [
            'event' => 'project_invitation',
            'title' => 'Project Invitation',
            'message' => "{$this->invitation->inviter->name} invited you to join \"{$this->invitation->project->name}\".",
            'url' => route('invitations.index'),
            'project_id' => $this->invitation->project_id,
            'invitation_id' => $this->invitation->id,
        ];
    }
}
