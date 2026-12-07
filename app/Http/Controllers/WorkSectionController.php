<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWorkSectionRequest;
use App\Http\Requests\UpdateWorkSectionRequest;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkSection;
use App\Notifications\SectionAssignedNotification;
use App\Services\ActivityLogger;
use App\Services\ProjectProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WorkSectionController extends Controller
{
    public function __construct(
        public ActivityLogger $activityLogger,
        public ProjectProgressService $progressService
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        $project->load([
            'owner:id,name,public_id',
            'members:id,name,public_id',
            'workSections.members:id,name,public_id',
            'workSections.tasks',
        ]);

        $sections = $project->workSections->map(fn (WorkSection $section): array => [
            'section' => $section,
            'metrics' => $this->progressService->sectionMetrics($section),
        ]);

        return view('sections.index', [
            'project' => $project,
            'isOwner' => $project->isOwner($request->user()),
            'sections' => $sections,
        ]);
    }

    public function store(StoreWorkSectionRequest $request, Project $project): RedirectResponse
    {
        $data = $request->validated();

        $section = DB::transaction(function () use ($project, $request, $data): WorkSection {
            $nextPosition = $data['position'] ?? (($project->workSections()->max('position') ?? -1) + 1);

            $section = $project->workSections()->create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'deadline' => $data['deadline'] ?? null,
                'position' => $nextPosition,
            ]);

            $this->activityLogger->logProject(
                $project,
                $request->user(),
                'section_created',
                "{$request->user()->name} created work section \"{$section->name}\"."
            );

            return $section;
        });

        return redirect()->route('projects.sections.show', [$project, $section])
            ->with('status', "Work section \"{$section->name}\" created.");
    }

    public function show(Request $request, Project $project, WorkSection $section): View
    {
        Gate::authorize('view', $section);

        $project->load(['owner:id,name,public_id', 'members:id,name,public_id']);
        $section->load([
            'members:id,name,public_id,email',
            'tasks.assignee:id,name,public_id',
            'tasks.creator:id,name',
            'tasks' => fn ($q) => $q->withCount(['comments', 'checklists']),
        ]);

        $availableProjectMembers = $project->members->reject(
            fn (User $member): bool => $section->members->contains('id', $member->id)
        )->values();

        return view('sections.show', [
            'project' => $project,
            'section' => $section,
            'metrics' => $this->progressService->sectionMetrics($section),
            'isOwner' => $project->isOwner($request->user()),
            'canCreateTask' => $request->user()->can('createTask', $section),
            'availableProjectMembers' => $availableProjectMembers,
        ]);
    }

    public function update(UpdateWorkSectionRequest $request, WorkSection $section): RedirectResponse
    {
        $section->loadMissing('project');
        $data = $request->validated();

        DB::transaction(function () use ($section, $request, $data): void {
            $section->update([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'deadline' => $data['deadline'] ?? null,
                'position' => $data['position'] ?? $section->position,
            ]);

            $this->activityLogger->logProject(
                $section->project,
                $request->user(),
                'section_updated',
                "{$request->user()->name} updated work section \"{$section->name}\"."
            );
        });

        return back()->with('status', 'Work section updated.');
    }

    public function destroy(Request $request, WorkSection $section): RedirectResponse
    {
        Gate::authorize('delete', $section);
        $section->loadMissing('project');

        if ($section->tasks()->exists()) {
            return back()->withErrors([
                'section' => 'Cannot delete a work section that still has active tasks. Remove or resolve its tasks first.',
            ]);
        }

        $sectionName = $section->name;
        $project = $section->project;

        DB::transaction(function () use ($section, $project, $request, $sectionName): void {
            $section->delete();

            $this->activityLogger->logProject(
                $project,
                $request->user(),
                'section_deleted',
                "{$request->user()->name} deleted work section \"{$sectionName}\"."
            );
        });

        return redirect()->route('projects.sections.index', $project)
            ->with('status', "Work section \"{$sectionName}\" deleted.");
    }

    public function addMember(Request $request, WorkSection $section): RedirectResponse
    {
        Gate::authorize('manageMembers', $section);
        $section->loadMissing('project');

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $member = User::findOrFail($validated['user_id']);

        if (! $section->project->hasMember($member)) {
            throw ValidationException::withMessages([
                'user_id' => 'User must be a project member before being assigned to a work section.',
            ]);
        }

        $alreadyMember = $section->hasMember($member);

        DB::transaction(function () use ($section, $member, $request, $alreadyMember): void {
            if (! $alreadyMember) {
                $section->members()->attach($member->id);

                $this->activityLogger->logProject(
                    $section->project,
                    $request->user(),
                    'section_member_added',
                    "{$request->user()->name} added {$member->name} to section \"{$section->name}\"."
                );
            }
        });

        if (! $alreadyMember && (int) $member->id !== (int) $request->user()->id) {
            $member->notify(new SectionAssignedNotification($section));
        }

        return back()->with('status', "{$member->name} is assigned to \"{$section->name}\".");
    }

    public function removeMember(Request $request, WorkSection $section, User $user): RedirectResponse
    {
        Gate::authorize('manageMembers', $section);
        $section->loadMissing('project');

        DB::transaction(function () use ($section, $user, $request): void {
            $section->members()->detach($user->id);

            $this->activityLogger->logProject(
                $section->project,
                $request->user(),
                'section_member_removed',
                "{$request->user()->name} removed {$user->name} from section \"{$section->name}\"."
            );
        });

        return back()->with('status', "{$user->name} removed from \"{$section->name}\".");
    }
}
