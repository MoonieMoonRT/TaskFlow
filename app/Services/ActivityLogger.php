<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\User;

class ActivityLogger
{
    public function logProject(Project $project, User $user, string $action, string $description, ?Task $task = null): ProjectActivity
    {
        return ProjectActivity::create([
            'project_id' => $project->id,
            'user_id' => $user->id,
            'task_id' => $task?->id,
            'action' => $action,
            'description' => $description,
        ]);
    }

    public function logTask(Task $task, User $user, string $action, string $description): TaskActivity
    {
        $task->loadMissing('workSection.project');

        $this->logProject($task->workSection->project, $user, $action, $description, $task);

        return TaskActivity::create([
            'task_id' => $task->id,
            'user_id' => $user->id,
            'action' => $action,
            'description' => $description,
        ]);
    }
}
