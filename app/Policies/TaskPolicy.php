<?php

namespace App\Policies;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function view(User $user, Task $task): bool
    {
        $task->loadMissing('workSection.project');

        return $task->workSection->project->hasMember($user);
    }

    public function update(User $user, Task $task): bool
    {
        $task->loadMissing('workSection.project');

        if ($task->workSection->project->isArchived()) {
            return false;
        }

        if ($task->workSection->project->isOwner($user)) {
            return true;
        }

        if ((int) $task->assignee_id === (int) $user->id) {
            return true;
        }

        return $task->workSection->hasMember($user) && (int) $task->creator_id === (int) $user->id;
    }

    public function updateStatus(User $user, Task $task): bool
    {
        $task->loadMissing('workSection.project');

        if ($task->workSection->project->isArchived()) {
            return false;
        }

        return $task->workSection->project->isOwner($user)
            || (int) $task->assignee_id === (int) $user->id;
    }

    public function delete(User $user, Task $task): bool
    {
        $task->loadMissing('workSection.project');

        if ($task->workSection->project->isArchived()) {
            return false;
        }

        if ($task->workSection->project->isOwner($user)) {
            return true;
        }

        return (int) $task->creator_id === (int) $user->id && $task->status === TaskStatus::ToDo;
    }

    public function submit(User $user, Task $task): bool
    {
        $task->loadMissing('workSection.project');

        if ($task->workSection->project->isArchived()) {
            return false;
        }

        return (int) $task->assignee_id === (int) $user->id
            && $task->canBeSubmitted();
    }

    public function reopen(User $user, Task $task): bool
    {
        $task->loadMissing('workSection.project');

        return ! $task->workSection->project->isArchived()
            && $task->workSection->project->isOwner($user)
            && $task->status === TaskStatus::Done;
    }

    public function comment(User $user, Task $task): bool
    {
        $task->loadMissing('workSection.project');

        return $task->workSection->project->isOwner($user)
            || $task->workSection->hasMember($user);
    }

    public function manageChecklist(User $user, Task $task): bool
    {
        $task->loadMissing('workSection.project');

        if ($task->workSection->project->isArchived()) {
            return false;
        }

        return $task->workSection->project->isOwner($user)
            || (int) $task->assignee_id === (int) $user->id
            || $task->workSection->hasMember($user);
    }
}
