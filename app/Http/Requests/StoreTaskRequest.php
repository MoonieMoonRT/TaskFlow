<?php

namespace App\Http\Requests;

use App\Enums\TaskPriority;
use App\Models\WorkSection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $section = $this->route('section');

        return $this->user()?->can('createTask', $section) ?? false;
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
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('assignee_id')) {
                    return;
                }

                /** @var WorkSection $section */
                $section = $this->route('section');
                $assigneeId = $this->integer('assignee_id');

                if (! $section->members()->where('users.id', $assigneeId)->exists()) {
                    $validator->errors()->add('assignee_id', 'The assignee must be a member of this work section.');
                }
            },
        ];
    }
}
