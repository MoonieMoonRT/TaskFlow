<?php

namespace App\Services;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use App\Notifications\ProjectArchivedNotification;
use Illuminate\Support\Facades\DB;

class ProjectService
{
    public function __construct(public ActivityLogger $activityLogger) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $owner, array $data): Project
    {
        return DB::transaction(function () use ($owner, $data): Project {
            $project = Project::create([
                'owner_id' => $owner->id,
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'start_date' => $data['start_date'] ?? null,
                'deadline' => $data['deadline'] ?? null,
                'status' => $data['status'] ?? ProjectStatus::Active->value,
            ]);

            $project->members()->attach($owner->id, ['joined_at' => now()]);

            $this->activityLogger->logProject(
                $project,
                $owner,
                'project_created',
                "{$owner->name} created project \"{$project->name}\"."
            );

            return $project;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Project $project, User $actor, array $data): Project
    {
        return DB::transaction(function () use ($project, $actor, $data): Project {
            $newStatus = $data['status'] ?? $project->status->value;
            $completedAt = $project->completed_at;

            if ($newStatus === ProjectStatus::Completed->value && $completedAt === null) {
                $completedAt = now();
            } elseif ($newStatus !== ProjectStatus::Completed->value) {
                $completedAt = null;
            }

            $project->update([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'start_date' => $data['start_date'] ?? null,
                'deadline' => $data['deadline'] ?? null,
                'status' => $newStatus,
                'completed_at' => $completedAt,
            ]);

            $this->activityLogger->logProject(
                $project,
                $actor,
                'project_updated',
                "{$actor->name} updated project details."
            );

            return $project;
        });
    }

    public function archive(Project $project, User $actor): Project
    {
        $membersToNotify = DB::transaction(function () use ($project, $actor) {
            $project->update([
                'status' => ProjectStatus::Archived->value,
                'archived_at' => now(),
            ]);

            $this->activityLogger->logProject(
                $project,
                $actor,
                'project_archived',
                "{$actor->name} archived project \"{$project->name}\"."
            );

            return $project->members()->where('users.id', '!=', $actor->id)->get();
        });

        foreach ($membersToNotify as $member) {
            $member->notify(new ProjectArchivedNotification($project));
        }

        return $project;
    }
}
