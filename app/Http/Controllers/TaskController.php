<?php

namespace App\Http\Controllers;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Task;
use App\Models\TaskChecklist;
use App\Models\User;
use App\Models\WorkSection;
use App\Notifications\TaskAssignedNotification;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(public ActivityLogger $activityLogger) {}

    public function store(StoreTaskRequest $request, WorkSection $section): RedirectResponse
    {
        $section->loadMissing('project');
        $data = $request->validated();
        $creator = $request->user();

        $task = DB::transaction(function () use ($section, $creator, $data): Task {
            $nextPosition = ($section->tasks()->max('position') ?? -1) + 1;

            $task = Task::create([
                'work_section_id' => $section->id,
                'creator_id' => $creator->id,
                'assignee_id' => (int) $data['assignee_id'],
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'priority' => $data['priority'],
                'status' => TaskStatus::ToDo->value,
                'deadline' => $data['deadline'] ?? null,
                'position' => $nextPosition,
            ]);

            $assignee = User::findOrFail($task->assignee_id);
            $this->activityLogger->logTask(
                $task,
                $creator,
                'task_created',
                "{$creator->name} created task \"{$task->title}\" assigned to {$assignee->name}."
            );

            return $task;
        });

        if ((int) $task->assignee_id !== (int) $creator->id) {
            $task->loadMissing('assignee');
            $task->assignee->notify(new TaskAssignedNotification($task));
        }

        return redirect()->route('tasks.show', $task)
            ->with('status', "Task \"{$task->title}\" created.");
    }

    public function show(Request $request, Task $task): View
    {
        Gate::authorize('view', $task);

        $task->load([
            'workSection.project.owner:id,name,public_id',
            'workSection.members:id,name,public_id',
            'creator:id,name,public_id',
            'assignee:id,name,public_id',
            'submissions.submitter:id,name,public_id',
            'submissions.reviewer:id,name,public_id',
            'submissions.evidenceDeletedBy:id,name',
            'comments.user:id,name,public_id',
            'checklists',
            'activities.user:id,name',
        ]);

        $project = $task->workSection->project;
        $user = $request->user();

        return view('tasks.show', [
            'task' => $task,
            'project' => $project,
            'section' => $task->workSection,
            'isOwner' => $project->isOwner($user),
            'priorities' => TaskPriority::cases(),
        ]);
    }

    public function update(UpdateTaskRequest $request, Task $task): RedirectResponse
    {
        $task->loadMissing('workSection.project');
        $data = $request->validated();
        $actor = $request->user();
        $oldAssigneeId = (int) $task->assignee_id;
        $oldStatus = $task->status;

        DB::transaction(function () use ($task, $data, $actor, $oldStatus): void {
            $newStatus = $data['status'] ?? $task->status->value;

            $task->update([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'assignee_id' => (int) $data['assignee_id'],
                'priority' => $data['priority'],
                'deadline' => $data['deadline'] ?? null,
                'status' => $newStatus,
            ]);

            if ($oldStatus->value !== $newStatus) {
                $statusLabel = TaskStatus::from($newStatus)->label();
                $this->activityLogger->logTask(
                    $task,
                    $actor,
                    'task_status_changed',
                    "{$actor->name} changed status of \"{$task->title}\" from {$oldStatus->label()} to {$statusLabel}."
                );
            } else {
                $this->activityLogger->logTask(
                    $task,
                    $actor,
                    'task_updated',
                    "{$actor->name} updated task \"{$task->title}\"."
                );
            }
        });

        $task->refresh();
        if ((int) $task->assignee_id !== $oldAssigneeId && (int) $task->assignee_id !== (int) $actor->id) {
            $task->load('assignee');
            $task->assignee->notify(new TaskAssignedNotification($task));
        }

        return redirect()->route('tasks.show', $task)
            ->with('status', 'Task updated.');
    }

    public function updateStatus(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('updateStatus', $task);

        $validated = $request->validate([
            'status' => ['required', Rule::in([TaskStatus::ToDo->value, TaskStatus::InProgress->value])],
        ], [
            'status.in' => 'Tasks can only be moved directly between To Do and In Progress. Submit evidence to enter In Review.',
        ]);

        if (! in_array($task->status, [TaskStatus::ToDo, TaskStatus::InProgress], true)) {
            return back()->withErrors([
                'status' => 'Cannot directly change status while task is In Review or Done.',
            ]);
        }

        $targetStatus = TaskStatus::from($validated['status']);
        if ($targetStatus === $task->status) {
            return back();
        }

        $actor = $request->user();
        $oldStatus = $task->status;

        DB::transaction(function () use ($task, $targetStatus, $oldStatus, $actor): void {
            $task->update(['status' => $targetStatus->value]);

            $this->activityLogger->logTask(
                $task,
                $actor,
                'task_status_changed',
                "{$actor->name} moved \"{$task->title}\" from {$oldStatus->label()} to {$targetStatus->label()}."
            );
        });

        return back()->with('status', "Task moved to {$targetStatus->label()}.");
    }

    public function reopen(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('reopen', $task);

        $actor = $request->user();

        DB::transaction(function () use ($task, $actor): void {
            $task->update([
                'status' => TaskStatus::InProgress->value,
                'completed_at' => null,
            ]);

            $this->activityLogger->logTask(
                $task,
                $actor,
                'task_reopened',
                "{$actor->name} reopened completed task \"{$task->title}\"."
            );
        });

        return redirect()->route('tasks.show', $task)
            ->with('status', 'Task reopened and returned to In Progress.');
    }

    public function destroy(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('delete', $task);
        $task->loadMissing('workSection.project');

        $section = $task->workSection;
        $project = $section->project;
        $title = $task->title;

        DB::transaction(function () use ($task, $project, $request, $title): void {
            $this->activityLogger->logProject(
                $project,
                $request->user(),
                'task_deleted',
                "{$request->user()->name} archived/removed task \"{$title}\".",
                $task
            );

            $task->delete();
        });

        return redirect()->route('projects.sections.show', [$project, $section])
            ->with('status', "Task \"{$title}\" removed.");
    }

    public function storeComment(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('comment', $task);

        $validated = $request->validate([
            'comment' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($task, $request, $validated): void {
            $task->comments()->create([
                'user_id' => $request->user()->id,
                'comment' => $validated['comment'],
            ]);

            $this->activityLogger->logTask(
                $task,
                $request->user(),
                'comment_added',
                "{$request->user()->name} commented on \"{$task->title}\"."
            );
        });

        return back()->with('status', 'Comment added.');
    }

    public function storeChecklist(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('manageChecklist', $task);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
        ]);

        $task->checklists()->create([
            'title' => $validated['title'],
            'is_completed' => false,
        ]);

        return back()->with('status', 'Checklist item added.');
    }

    public function toggleChecklist(Task $task, TaskChecklist $checklist): RedirectResponse
    {
        Gate::authorize('manageChecklist', $task);

        abort_unless((int) $checklist->task_id === (int) $task->id, 404);

        $checklist->update([
            'is_completed' => ! $checklist->is_completed,
        ]);

        return back();
    }

    public function destroyChecklist(Task $task, TaskChecklist $checklist): RedirectResponse
    {
        Gate::authorize('manageChecklist', $task);

        abort_unless((int) $checklist->task_id === (int) $task->id, 404);

        $checklist->delete();

        return back();
    }
}
