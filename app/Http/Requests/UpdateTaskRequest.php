<?php

namespace App\Http\Requests;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $this->user()?->can('update', $task) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'assignee_id' => ['required', 'integer', 'exists:users,id'],
            'priority' => ['required', Rule::enum(TaskPriority::class)],
            'deadline' => ['nullable', 'date'],
            'status' => ['nullable', Rule::enum(TaskStatus::class)],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Task $task */
                $task = $this->route('task');
                $task->loadMissing('workSection');

                if (! $validator->errors()->has('assignee_id')) {
                    $assigneeId = $this->integer('assignee_id');
                    if (! $task->workSection->members()->where('users.id', $assigneeId)->exists()) {
                        $validator->errors()->add('assignee_id', 'The assignee must be a member of this work section.');
                    }
                }

                if ($this->filled('status') && ! $validator->errors()->has('status')) {
                    $requestedStatus = TaskStatus::from($this->string('status')->toString());

                    if ($requestedStatus !== $task->status) {
                        $allowedManual = [TaskStatus::ToDo, TaskStatus::InProgress];
                        if (! in_array($task->status, $allowedManual, true) || ! in_array($requestedStatus, $allowedManual, true)) {
                            $validator->errors()->add(
                                'status',
                                'Tasks can only transition to In Review via submission and to Done via Owner approval.'
                            );
                        }
                    }
                }
            },
        ];
    }
}
