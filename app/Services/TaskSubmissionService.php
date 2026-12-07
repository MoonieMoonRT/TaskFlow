<?php

namespace App\Services;

use App\Enums\SubmissionStatus;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Notifications\SubmissionReviewedNotification;
use App\Notifications\SubmissionSubmittedNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class TaskSubmissionService
{
    public function __construct(
        public EvidenceService $evidenceService,
        public ActivityLogger $activityLogger
    ) {}

    public function submit(Task $task, User $submitter, UploadedFile $evidence, ?string $note): TaskSubmission
    {
        $task->loadMissing('workSection.project.owner');
        $stored = $this->evidenceService->storePng($evidence, $task);

        try {
            $submission = DB::transaction(function () use ($task, $submitter, $stored, $note): TaskSubmission {
                $lockedTask = Task::whereKey($task->id)->lockForUpdate()->firstOrFail();

                if (! $lockedTask->canBeSubmitted()) {
                    throw ValidationException::withMessages([
                        'task' => 'This task cannot be submitted in its current status.',
                    ]);
                }

                $hasPending = TaskSubmission::where('task_id', $lockedTask->id)
                    ->where('status', SubmissionStatus::Pending->value)
                    ->exists();

                if ($hasPending) {
                    throw ValidationException::withMessages([
                        'task' => 'This task already has a pending submission awaiting review.',
                    ]);
                }

                $submission = TaskSubmission::create([
                    'task_id' => $lockedTask->id,
                    'submitted_by' => $submitter->id,
                    'evidence_path' => $stored['path'],
                    'evidence_original_name' => $stored['original_name'],
                    'evidence_mime_type' => $stored['mime_type'],
                    'evidence_size' => $stored['size'],
                    'note' => $note,
                    'status' => SubmissionStatus::Pending->value,
                    'submitted_at' => now(),
                ]);

                $lockedTask->update([
                    'status' => TaskStatus::InReview->value,
                ]);

                $this->activityLogger->logTask(
                    $lockedTask,
                    $submitter,
                    'submission_submitted',
                    "{$submitter->name} submitted \"{$lockedTask->title}\" for review with PNG evidence."
                );

                return $submission;
            });
        } catch (Throwable $exception) {
            $this->evidenceService->deleteStoredPath($stored['path']);

            throw $exception;
        }

        $owner = $task->workSection->project->owner;
        if ((int) $owner->id !== (int) $submitter->id) {
            $owner->notify(new SubmissionSubmittedNotification($submission));
        }

        return $submission;
    }

    public function approve(TaskSubmission $submission, User $reviewer, ?string $reviewNote = null): TaskSubmission
    {
        $submission->loadMissing(['task.workSection.project', 'submitter']);

        DB::transaction(function () use ($submission, $reviewer, $reviewNote): void {
            $lockedSubmission = TaskSubmission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            if (! $lockedSubmission->isPending()) {
                throw ValidationException::withMessages([
                    'submission' => 'This submission has already been reviewed.',
                ]);
            }

            $lockedSubmission->update([
                'status' => SubmissionStatus::Approved->value,
                'review_note' => $reviewNote,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);

            $lockedSubmission->task->update([
                'status' => TaskStatus::Done->value,
                'completed_at' => now(),
            ]);

            $this->activityLogger->logTask(
                $lockedSubmission->task,
                $reviewer,
                'submission_approved',
                "{$reviewer->name} approved submission for \"{$lockedSubmission->task->title}\"."
            );
        });

        $submission->refresh();
        $submission->submitter->notify(new SubmissionReviewedNotification($submission));

        return $submission;
    }

    public function requestRevision(TaskSubmission $submission, User $reviewer, string $reviewNote): TaskSubmission
    {
        $submission->loadMissing(['task.workSection.project', 'submitter']);

        DB::transaction(function () use ($submission, $reviewer, $reviewNote): void {
            $lockedSubmission = TaskSubmission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            if (! $lockedSubmission->isPending()) {
                throw ValidationException::withMessages([
                    'submission' => 'This submission has already been reviewed.',
                ]);
            }

            $lockedSubmission->update([
                'status' => SubmissionStatus::RevisionRequested->value,
                'review_note' => $reviewNote,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);

            $lockedSubmission->task->update([
                'status' => TaskStatus::InProgress->value,
                'completed_at' => null,
            ]);

            $this->activityLogger->logTask(
                $lockedSubmission->task,
                $reviewer,
                'revision_requested',
                "{$reviewer->name} requested revision on \"{$lockedSubmission->task->title}\": {$reviewNote}"
            );
        });

        $submission->refresh();
        $submission->submitter->notify(new SubmissionReviewedNotification($submission));

        return $submission;
    }
}
