<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Enums\SubmissionStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Project;
use App\Models\TaskSubmission;
use App\Services\ProjectProgressService;
use App\Services\ProjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(
        public ProjectService $projectService,
        public ProjectProgressService $progressService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $query = $user->projects()
            ->with(['owner:id,name,public_id', 'workSections.tasks'])
            ->withCount('members');

        if ($request->filled('q')) {
            $term = $request->string('q')->trim()->toString();
            $query->where(function ($q) use ($term): void {
                $q->whereLike('projects.name', "%{$term}%", caseSensitive: false)
                    ->orWhereLike('projects.description', "%{$term}%", caseSensitive: false);
            });
        }

        if ($request->filled('status')) {
            $status = ProjectStatus::tryFrom($request->string('status')->toString());
            if ($status !== null) {
                $query->where('projects.status', $status->value);
            }
        }

        if ($request->string('role')->toString() === 'owner') {
            $query->where('projects.owner_id', $user->id);
        } elseif ($request->string('role')->toString() === 'member') {
            $query->where('projects.owner_id', '!=', $user->id);
        }

        $projects = $query->latest('projects.updated_at')->get()->map(function (Project $project) use ($user): array {
            $tasks = $project->workSections->flatMap->tasks;

            return [
                'project' => $project,
                'progress' => $this->progressService->projectProgress($project),
                'is_owner' => $project->isOwner($user),
                'sections_count' => $project->workSections->count(),
                'tasks_count' => $tasks->count(),
                'in_review_count' => $tasks->where('status', TaskStatus::InReview)->count(),
            ];
        });

        return view('projects.index', [
            'projects' => $projects,
            'statuses' => ProjectStatus::cases(),
        ]);
    }

    public function create(): View
    {
        return view('projects.create', [
            'statuses' => [ProjectStatus::Planning, ProjectStatus::Active],
        ]);
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $project = $this->projectService->create($request->user(), $request->validated());

        return redirect()->route('projects.show', $project)
            ->with('status', "Project \"{$project->name}\" created successfully.");
    }

    public function show(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        $project->load([
            'owner:id,name,public_id,email',
            'members:id,name,public_id,email',
            'workSections.members:id,name,public_id',
            'workSections.tasks.assignee:id,name',
        ]);

        $sectionSummaries = $project->workSections->map(fn ($section): array => [
            'section' => $section,
            'metrics' => $this->progressService->sectionMetrics($section),
        ]);

        $allTasks = $project->workSections->flatMap->tasks;

        $pendingReviewsCount = 0;
        if ($project->isOwner($request->user())) {
            $pendingReviewsCount = TaskSubmission::query()
                ->where('status', SubmissionStatus::Pending->value)
                ->whereHas('task.workSection', fn ($q) => $q->where('project_id', $project->id))
                ->count();
        }

        $recentActivities = $project->activities()
            ->with(['user:id,name', 'task:id,title'])
            ->limit(10)
            ->get();

        return view('projects.show', [
            'project' => $project,
            'isOwner' => $project->isOwner($request->user()),
            'projectProgress' => $this->progressService->projectProgress($project),
            'sectionSummaries' => $sectionSummaries,
            'totalTasks' => $allTasks->count(),
            'doneTasks' => $allTasks->where('status', TaskStatus::Done)->count(),
            'inReviewTasks' => $allTasks->where('status', TaskStatus::InReview)->count(),
            'overdueTasks' => $allTasks->filter(fn ($task): bool => $task->isOverdue())->count(),
            'pendingReviewsCount' => $pendingReviewsCount,
            'recentActivities' => $recentActivities,
        ]);
    }

    public function edit(Project $project): View
    {
        Gate::authorize('update', $project);

        return view('projects.edit', [
            'project' => $project,
            'statuses' => [ProjectStatus::Planning, ProjectStatus::Active, ProjectStatus::Completed],
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        $this->projectService->update($project, $request->user(), $request->validated());

        return redirect()->route('projects.show', $project)
            ->with('status', 'Project settings updated.');
    }

    public function archive(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('archive', $project);

        $this->projectService->archive($project, $request->user());

        return redirect()->route('projects.show', $project)
            ->with('status', "Project \"{$project->name}\" has been archived.");
    }

    public function board(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        $project->load(['members:id,name,public_id', 'workSections:id,project_id,name']);

        $taskQuery = $project->tasks()
            ->with(['workSection:id,project_id,name', 'assignee:id,name,public_id'])
            ->withCount(['comments', 'checklists']);

        if ($request->filled('section_id')) {
            $taskQuery->where('tasks.work_section_id', $request->integer('section_id'));
        }

        if ($request->filled('assignee_id')) {
            $taskQuery->where('tasks.assignee_id', $request->integer('assignee_id'));
        }

        if ($request->filled('priority')) {
            $priority = TaskPriority::tryFrom($request->string('priority')->toString());
            if ($priority !== null) {
                $taskQuery->where('tasks.priority', $priority->value);
            }
        }

        if ($request->filled('q')) {
            $term = $request->string('q')->trim()->toString();
            $taskQuery->whereLike('tasks.title', "%{$term}%", caseSensitive: false);
        }

        $tasks = $taskQuery->orderBy('tasks.position')->orderBy('tasks.id')->get();

        $columns = collect(TaskStatus::cases())->mapWithKeys(fn (TaskStatus $status): array => [
            $status->value => [
                'status' => $status,
                'tasks' => $tasks->where('status', $status)->values(),
            ],
        ]);

        return view('projects.board', [
            'project' => $project,
            'isOwner' => $project->isOwner($request->user()),
            'columns' => $columns,
            'priorities' => TaskPriority::cases(),
        ]);
    }

    public function teamDashboard(Project $project): View
    {
        Gate::authorize('viewTeamDashboard', $project);

        $analytics = $this->progressService->teamDashboardData($project);

        $pendingQueue = TaskSubmission::query()
            ->where('status', SubmissionStatus::Pending->value)
            ->whereHas('task.workSection', fn ($q) => $q->where('project_id', $project->id))
            ->with(['task.workSection:id,name', 'submitter:id,name'])
            ->latest('submitted_at')
            ->limit(5)
            ->get();

        $recentActivities = $project->activities()
            ->with(['user:id,name', 'task:id,title'])
            ->limit(10)
            ->get();

        return view('projects.team-dashboard', [
            'project' => $project,
            'analytics' => $analytics,
            'pendingQueue' => $pendingQueue,
            'recentActivities' => $recentActivities,
        ]);
    }

    public function activity(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        $query = $project->activities()->with(['user:id,name', 'task:id,title']);

        if ($request->filled('action')) {
            $query->where('action', $request->string('action')->toString());
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        $activities = $query->paginate(25)->withQueryString();
        $project->load('members:id,name');

        $actions = $project->activities()->reorder('action')->select('action')->distinct()->pluck('action');

        return view('projects.activity', [
            'project' => $project,
            'isOwner' => $project->isOwner($request->user()),
            'activities' => $activities,
            'actions' => $actions,
        ]);
    }
}
