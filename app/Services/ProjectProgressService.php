<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkSection;
use Illuminate\Support\Collection;

class ProjectProgressService
{
    /**
     * Calculate progress for a single work section using preloaded or direct counts.
     *
     * @return array{total: int, done: int, in_review: int, in_progress: int, to_do: int, overdue: int, percentage: ?int}
     */
    public function sectionMetrics(WorkSection $section): array
    {
        $tasks = $section->relationLoaded('tasks')
            ? $section->tasks
            : $section->tasks()->get();

        $total = $tasks->count();
        $done = $tasks->where('status', TaskStatus::Done)->count();
        $inReview = $tasks->where('status', TaskStatus::InReview)->count();
        $inProgress = $tasks->where('status', TaskStatus::InProgress)->count();
        $toDo = $tasks->where('status', TaskStatus::ToDo)->count();
        $overdue = $tasks->filter(fn (Task $task): bool => $task->isOverdue())->count();

        return [
            'total' => $total,
            'done' => $done,
            'in_review' => $inReview,
            'in_progress' => $inProgress,
            'to_do' => $toDo,
            'overdue' => $overdue,
            'percentage' => $total > 0 ? (int) round(($done / $total) * 100) : null,
        ];
    }

    /**
     * Project progress = average of section percentages for sections with >= 1 task.
     * Sections without tasks are excluded; project without tasks/sections = 0%.
     */
    public function projectProgress(Project $project): int
    {
        $sections = $project->relationLoaded('workSections')
            ? $project->workSections
            : $project->workSections()->with('tasks')->get();

        $percentages = $sections
            ->map(fn (WorkSection $section): ?int => $this->sectionMetrics($section)['percentage'])
            ->filter(fn (?int $percentage): bool => $percentage !== null);

        if ($percentages->isEmpty()) {
            return 0;
        }

        return (int) round($percentages->avg());
    }

    /**
     * Aggregate comprehensive analytics for the Owner's Team Dashboard.
     *
     * @return array<string, mixed>
     */
    public function teamDashboardData(Project $project): array
    {
        $project->loadMissing([
            'members:id,public_id,name,email',
            'workSections.members:id,name,public_id',
            'workSections.tasks.assignee:id,name,public_id',
        ]);

        foreach ($project->workSections as $section) {
            foreach ($section->tasks as $task) {
                $task->setRelation('workSection', $section);
            }
        }

        $allTasks = $project->workSections->flatMap->tasks;

        $totalTasks = $allTasks->count();
        $doneCount = $allTasks->where('status', TaskStatus::Done)->count();
        $inProgressCount = $allTasks->where('status', TaskStatus::InProgress)->count();
        $inReviewCount = $allTasks->where('status', TaskStatus::InReview)->count();
        $toDoCount = $allTasks->where('status', TaskStatus::ToDo)->count();
        $overdueCount = $allTasks->filter(fn (Task $task): bool => $task->isOverdue())->count();

        $sectionRows = $project->workSections->map(function (WorkSection $section): array {
            $metrics = $this->sectionMetrics($section);

            return [
                'section' => $section,
                'members_count' => $section->members->count(),
                ...$metrics,
            ];
        });

        $memberWorkload = $project->members->map(function (User $member) use ($allTasks): array {
            $assigned = $allTasks->where('assignee_id', $member->id);
            $active = $assigned->where('status', '!=', TaskStatus::Done)->count();
            $done = $assigned->where('status', TaskStatus::Done)->count();
            $inReview = $assigned->where('status', TaskStatus::InReview)->count();
            $overdue = $assigned->filter(fn (Task $task): bool => $task->isOverdue())->count();

            return [
                'user' => $member,
                'total' => $assigned->count(),
                'active' => $active,
                'done' => $done,
                'in_review' => $inReview,
                'overdue' => $overdue,
            ];
        })->sortByDesc('active')->values();

        // Weekly completion trend (last 4 weeks including current week)
        $weeklyCompleted = collect(range(3, 0))->map(function (int $weeksAgo) use ($allTasks): array {
            $start = now()->startOfWeek()->subWeeks($weeksAgo);
            $end = (clone $start)->endOfWeek();

            $count = $allTasks->filter(function (Task $task) use ($start, $end): bool {
                return $task->status === TaskStatus::Done
                    && $task->completed_at !== null
                    && $task->completed_at->between($start, $end);
            })->count();

            return [
                'label' => $start->format('d M'),
                'completed' => $count,
            ];
        });

        $upcomingDeadlines = $allTasks
            ->filter(fn (Task $task): bool => $task->status !== TaskStatus::Done && $task->deadline !== null)
            ->sortBy('deadline')
            ->take(6)
            ->values();

        return [
            'project_progress' => $this->projectProgress($project),
            'total_tasks' => $totalTasks,
            'done_count' => $doneCount,
            'in_progress_count' => $inProgressCount,
            'in_review_count' => $inReviewCount,
            'to_do_count' => $toDoCount,
            'overdue_count' => $overdueCount,
            'completion_rate' => $totalTasks > 0 ? (int) round(($doneCount / $totalTasks) * 100) : 0,
            'status_distribution' => [
                ['label' => 'To Do', 'count' => $toDoCount, 'color' => '#F7E7A8', 'stroke' => '#D97706'],
                ['label' => 'In Progress', 'count' => $inProgressCount, 'color' => '#DED7F7', 'stroke' => '#7C3AED'],
                ['label' => 'In Review', 'count' => $inReviewCount, 'color' => '#F7D5DE', 'stroke' => '#E11D48'],
                ['label' => 'Done', 'count' => $doneCount, 'color' => '#D8E9D5', 'stroke' => '#059669'],
            ],
            'section_rows' => $sectionRows,
            'member_workload' => $memberWorkload,
            'weekly_completed' => $weeklyCompleted,
            'upcoming_deadlines' => $upcomingDeadlines,
        ];
    }

    /**
     * Personal dashboard statistics for the authenticated user across all their projects.
     *
     * @return array<string, mixed>
     */
    public function personalDashboardData(User $user): array
    {
        $assignedTasks = Task::query()
            ->where('assignee_id', $user->id)
            ->with(['workSection.project'])
            ->orderByRaw('CASE WHEN deadline IS NULL THEN 1 ELSE 0 END')
            ->orderBy('deadline')
            ->orderByDesc('updated_at')
            ->get();

        $total = $assignedTasks->count();
        $toDo = $assignedTasks->where('status', TaskStatus::ToDo)->count();
        $inProgress = $assignedTasks->where('status', TaskStatus::InProgress)->count();
        $inReview = $assignedTasks->where('status', TaskStatus::InReview)->count();
        $done = $assignedTasks->where('status', TaskStatus::Done)->count();
        $overdue = $assignedTasks->filter(fn (Task $task): bool => $task->isOverdue())->count();

        /** @var Collection<int, Project> $projects */
        $projects = $user->projects()
            ->with(['workSections.tasks', 'owner:id,name'])
            ->latest('projects.updated_at')
            ->get();

        $projectProgressList = $projects->map(fn (Project $project): array => [
            'project' => $project,
            'progress' => $this->projectProgress($project),
            'is_owner' => $project->isOwner($user),
            'in_review_count' => $project->workSections->flatMap->tasks->where('status', TaskStatus::InReview)->count(),
        ]);

        $upcomingDeadlines = $assignedTasks
            ->filter(fn (Task $task): bool => $task->status !== TaskStatus::Done && $task->deadline !== null)
            ->take(6)
            ->values();

        return [
            'assigned_tasks' => $assignedTasks,
            'summary' => [
                'assigned' => $total,
                'to_do' => $toDo,
                'in_progress' => $inProgress,
                'in_review' => $inReview,
                'overdue' => $overdue,
                'completed' => $done,
            ],
            'status_distribution' => [
                ['label' => 'To Do', 'count' => $toDo, 'color' => '#F7E7A8', 'stroke' => '#D97706'],
                ['label' => 'In Progress', 'count' => $inProgress, 'color' => '#DED7F7', 'stroke' => '#7C3AED'],
                ['label' => 'In Review', 'count' => $inReview, 'color' => '#F7D5DE', 'stroke' => '#E11D48'],
                ['label' => 'Done', 'count' => $done, 'color' => '#D8E9D5', 'stroke' => '#059669'],
            ],
            'upcoming_deadlines' => $upcomingDeadlines,
            'project_progress' => $projectProgressList,
        ];
    }
}
