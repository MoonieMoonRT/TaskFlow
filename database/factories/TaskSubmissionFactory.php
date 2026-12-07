<?php

namespace Database\Factories;

use App\Enums\SubmissionStatus;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskSubmission>
 */
class TaskSubmissionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'task_id' => Task::factory(),
            'submitted_by' => User::factory(),
            'evidence_path' => 'submissions/1/1/sample.png',
            'evidence_original_name' => 'evidence.png',
            'evidence_mime_type' => 'image/png',
            'evidence_size' => 10240,
            'note' => fake()->sentence(),
            'status' => SubmissionStatus::Pending,
            'submitted_at' => now(),
        ];
    }
}
