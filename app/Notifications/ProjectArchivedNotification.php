<?php

namespace App\Notifications;

use App\Models\Project;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ProjectArchivedNotification extends Notification
{
    use Queueable;

    public function __construct(public Project $project) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'event' => 'project_archived',
            'title' => 'Project Archived',
            'message' => "Project \"{$this->project->name}\" has been archived by the Owner.",
            'url' => route('projects.show', $this->project->id),
            'project_id' => $this->project->id,
        ];
    }
}
