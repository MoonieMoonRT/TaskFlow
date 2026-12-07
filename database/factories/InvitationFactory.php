<?php

namespace Database\Factories;

use App\Enums\InvitationStatus;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invitation>
 */
class InvitationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'inviter_id' => User::factory(),
            'invitee_id' => User::factory(),
            'status' => InvitationStatus::Pending,
            'expires_at' => now()->addDays(14),
        ];
    }
}
