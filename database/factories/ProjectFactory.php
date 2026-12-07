<?php

namespace Database\Factories;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('-14 days', 'now');

        return [
            'owner_id' => User::factory(),
            'name' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'start_date' => $start->format('Y-m-d'),
            'deadline' => fake()->dateTimeBetween('+7 days', '+45 days')->format('Y-m-d'),
            'status' => ProjectStatus::Active,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Project $project): void {
            if (! $project->members()->where('users.id', $project->owner_id)->exists()) {
                $project->members()->attach($project->owner_id, ['joined_at' => now()]);
            }
        });
    }
}
