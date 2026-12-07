<?php

namespace App\Policies;

use App\Models\TaskSubmission;
use App\Models\User;

class TaskSubmissionPolicy
{
    public function view(User $user, TaskSubmission $submission): bool
    {
        $submission->loadMissing('task.workSection.project');

        return $submission->task->workSection->project->hasMember($user);
    }

    public function review(User $user, TaskSubmission $submission): bool
    {
        $submission->loadMissing('task.workSection.project');

        if ($submission->task->workSection->project->isArchived()) {
            return false;
        }

        return $submission->task->workSection->project->isOwner($user)
            && (int) $submission->submitted_by !== (int) $user->id
            && $submission->isPending();
    }

    public function downloadEvidence(User $user, TaskSubmission $submission): bool
    {
        $submission->loadMissing('task.workSection.project');

        if (! $submission->hasAvailableEvidence()) {
            return false;
        }

        return $submission->task->workSection->project->isOwner($user)
            || (int) $submission->submitted_by === (int) $user->id
            || (int) $submission->task->assignee_id === (int) $user->id;
    }

    public function deleteEvidence(User $user, TaskSubmission $submission): bool
    {
        $submission->loadMissing('task.workSection.project');

        return $submission->task->workSection->project->isOwner($user)
            && $submission->isApproved()
            && $submission->hasAvailableEvidence();
    }
}
