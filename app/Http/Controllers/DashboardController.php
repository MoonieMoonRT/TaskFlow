<?php

namespace App\Http\Controllers;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\ProjectActivity;
use App\Models\Task;
use App\Services\ProjectProgressService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(public ProjectProgressService $progressService) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $data = $this->progressService->personalDashboardData($user);

        $projectIds = $data['project_progress']->pluck('project.id');

        $recentActivities = ProjectActivity::query()
            ->whereIn('project_id', $projectIds)
            ->with(['user:id,name', 'project:id,name'])
            ->latest()
            ->limit(8)
            ->get();

        $filteredTasks = $data['assigned_tasks'];

        if ($request->filled('status')) {
            $status = TaskStatus::tryFrom($request->string('status')->toString());
            if ($status !== null) {
                $filteredTasks = $filteredTasks->where('status', $status);
            }
        }

        if ($request->filled('priority')) {
            $priority = TaskPriority::tryFrom($request->string('priority')->toString());
            if ($priority !== null) {
                $filteredTasks = $filteredTasks->where('priority', $priority);
            }
        }

        if ($request->filled('project_id')) {
            $projectId = $request->integer('project_id');
            $filteredTasks = $filteredTasks->filter(
                fn (Task $task): bool => (int) $task->workSection->project_id === $projectId
            );
        }

        return view('dashboard.index', [
            'user' => $user,
            'summary' => $data['summary'],
            'statusDistribution' => $data['status_distribution'],
            'upcomingDeadlines' => $data['upcoming_deadlines'],
            'projectProgress' => $data['project_progress'],
            'tasks' => $filteredTasks->values(),
            'recentActivities' => $recentActivities,
            'statuses' => TaskStatus::cases(),
            'priorities' => TaskPriority::cases(),
        ]);
    }

    public function myTasks(Request $request): View
    {
        $user = $request->user();

        $query = Task::query()
            ->where('assignee_id', $user->id)
            ->with(['workSection.project', 'assignee:id,name']);

        if ($request->filled('q')) {
            $term = $request->string('q')->trim()->toString();
            $query->where(function ($q) use ($term): void {
                $q->whereLike('title', "%{$term}%", caseSensitive: false)
                    ->orWhereLike('description', "%{$term}%", caseSensitive: false);
            });
        }

        if ($request->filled('status')) {
            $status = TaskStatus::tryFrom($request->string('status')->toString());
            if ($status !== null) {
                $query->where('status', $status->value);
            }
        }

        if ($request->filled('priority')) {
            $priority = TaskPriority::tryFrom($request->string('priority')->toString());
            if ($priority !== null) {
                $query->where('priority', $priority->value);
            }
        }

        if ($request->filled('project_id')) {
            $projectId = $request->integer('project_id');
            $query->whereHas('workSection', fn ($q) => $q->where('project_id', $projectId));
        }

        if ($request->string('due')->toString() === 'overdue') {
            $query->whereNotNull('deadline')
                ->where('deadline', '<', today())
                ->where('status', '!=', TaskStatus::Done->value);
        } elseif ($request->string('due')->toString() === 'soon') {
            $query->whereNotNull('deadline')
                ->whereBetween('deadline', [today(), today()->addDays(3)])
                ->where('status', '!=', TaskStatus::Done->value);
        }

        $tasks = $query
            ->orderByRaw('CASE WHEN deadline IS NULL THEN 1 ELSE 0 END')
            ->orderBy('deadline')
            ->orderByDesc('updated_at')
            ->get();

        $projects = $user->projects()->orderBy('name')->get(['projects.id', 'projects.name']);

        return view('tasks.my-tasks', [
            'tasks' => $tasks,
            'projects' => $projects,
            'statuses' => TaskStatus::cases(),
            'priorities' => TaskPriority::cases(),
            'viewMode' => $request->string('view')->toString() === 'board' ? 'board' : 'table',
        ]);
    }
}
