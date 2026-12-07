<?php

namespace App\Notifications;

use App\Models\TaskSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SubmissionSubmittedNotification extends Notification
{
    use Queueable;

    public function __construct(public TaskSubmission $submission) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $this->submission->loadMissing(['task.workSection.project', 'submitter']);

        return [
            'event' => 'task_submission',
            'title' => 'Task Ready for Review',
            'message' => "{$this->submission->submitter->name} submitted \"{$this->submission->task->title}\" for review.",
            'url' => route('submissions.show', $this->submission->id),
            'project_id' => $this->submission->task->workSection->project_id,
            'task_id' => $this->submission->task_id,
            'submission_id' => $this->submission->id,
        ];
    }
}
