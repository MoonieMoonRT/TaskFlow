<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\WorkSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkSection>
 */
class WorkSectionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'deadline' => fake()->dateTimeBetween('+3 days', '+30 days')->format('Y-m-d'),
            'position' => 0,
        ];
    }
}
