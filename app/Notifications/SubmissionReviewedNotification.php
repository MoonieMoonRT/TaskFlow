<?php

namespace App\Notifications;

use App\Enums\SubmissionStatus;
use App\Models\TaskSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SubmissionReviewedNotification extends Notification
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
        $this->submission->loadMissing(['task.workSection.project', 'reviewer']);
        $approved = $this->submission->status === SubmissionStatus::Approved;

        return [
            'event' => $approved ? 'submission_approved' : 'revision_requested',
            'title' => $approved ? 'Submission Approved' : 'Revision Requested',
            'message' => $approved
                ? "Your submission for \"{$this->submission->task->title}\" was approved!"
                : "Revision requested for \"{$this->submission->task->title}\": {$this->submission->review_note}",
            'url' => route('tasks.show', $this->submission->task_id),
            'project_id' => $this->submission->task->workSection->project_id,
            'task_id' => $this->submission->task_id,
            'submission_id' => $this->submission->id,
        ];
    }
}
