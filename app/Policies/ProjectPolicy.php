<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Project $project): bool
    {
        return $project->hasMember($user);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Project $project): bool
    {
        return $project->isOwner($user);
    }

    public function archive(User $user, Project $project): bool
    {
        return $project->isOwner($user) && ! $project->isArchived();
    }

    public function invite(User $user, Project $project): bool
    {
        return $project->isOwner($user) && ! $project->isArchived();
    }

    public function manageMembers(User $user, Project $project): bool
    {
        return $project->isOwner($user);
    }

    public function viewTeamDashboard(User $user, Project $project): bool
    {
        return $project->isOwner($user);
    }

    public function viewReviewQueue(User $user, Project $project): bool
    {
        return $project->isOwner($user);
    }

    public function createSection(User $user, Project $project): bool
    {
        return $project->isOwner($user) && ! $project->isArchived();
    }
}
