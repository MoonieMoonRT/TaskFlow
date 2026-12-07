<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectMemberController extends Controller
{
    public function __construct(public ActivityLogger $activityLogger) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        $project->load([
            'owner:id,name,public_id,email',
            'members:id,name,public_id,email',
        ]);

        $invitations = collect();
        if ($project->isOwner($request->user())) {
            $invitations = $project->invitations()
                ->with(['invitee:id,name,public_id,email', 'inviter:id,name'])
                ->latest()
                ->get();
        }

        return view('projects.members', [
            'project' => $project,
            'isOwner' => $project->isOwner($request->user()),
            'invitations' => $invitations,
        ]);
    }

    public function destroy(Request $request, Project $project, User $user): RedirectResponse
    {
        Gate::authorize('manageMembers', $project);

        if ($project->isOwner($user)) {
            return back()->withErrors(['member' => 'The project owner cannot be removed from the project.']);
        }

        if (! $project->hasMember($user)) {
            return back()->withErrors(['member' => 'User is not a member of this project.']);
        }

        DB::transaction(function () use ($project, $user, $request): void {
            $sectionIds = $project->workSections()->pluck('id');
            if ($sectionIds->isNotEmpty()) {
                DB::table('work_section_user')
                    ->whereIn('work_section_id', $sectionIds)
                    ->where('user_id', $user->id)
                    ->delete();
            }

            $project->members()->detach($user->id);

            $this->activityLogger->logProject(
                $project,
                $request->user(),
                'member_removed',
                "{$request->user()->name} removed {$user->name} from the project."
            );
        });

        return back()->with('status', "{$user->name} has been removed from the project.");
    }
}
