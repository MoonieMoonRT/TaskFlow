<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TaskAssignedNotification extends Notification
{
    use Queueable;

    public function __construct(public Task $task) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $this->task->loadMissing('workSection.project');

        return [
            'event' => 'task_assigned',
            'title' => 'New Task Assigned',
            'message' => "You have been assigned to \"{$this->task->title}\" in \"{$this->task->workSection->project->name}\".",
            'url' => route('tasks.show', $this->task->id),
            'project_id' => $this->task->workSection->project_id,
            'task_id' => $this->task->id,
        ];
    }
}
