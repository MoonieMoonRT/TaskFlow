<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WorkSection;

class WorkSectionPolicy
{
    public function view(User $user, WorkSection $section): bool
    {
        $section->loadMissing('project');

        return $section->project->hasMember($user);
    }

    public function update(User $user, WorkSection $section): bool
    {
        $section->loadMissing('project');

        return $section->project->isOwner($user) && ! $section->project->isArchived();
    }

    public function delete(User $user, WorkSection $section): bool
    {
        $section->loadMissing('project');

        return $section->project->isOwner($user) && ! $section->project->isArchived();
    }

    public function manageMembers(User $user, WorkSection $section): bool
    {
        $section->loadMissing('project');

        return $section->project->isOwner($user) && ! $section->project->isArchived();
    }

    public function createTask(User $user, WorkSection $section): bool
    {
        $section->loadMissing('project');

        if ($section->project->isArchived()) {
            return false;
        }

        return $section->project->isOwner($user) || $section->hasMember($user);
    }
}
