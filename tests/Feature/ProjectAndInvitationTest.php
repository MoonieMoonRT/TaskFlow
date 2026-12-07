<?php

namespace Tests\Feature;

use App\Enums\InvitationStatus;
use App\Enums\ProjectStatus;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\User;
use App\Notifications\InvitationRespondedNotification;
use App\Notifications\ProjectInvitationNotification;
use App\Services\ActivityLogger;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

class ProjectAndInvitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_t03_create_project_sets_creator_as_owner_and_member(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('projects.store'), [
            'name' => 'Launch MVP',
            'description' => 'Core product launch workspace',
            'start_date' => '2026-12-01',
            'deadline' => '2026-12-30',
            'status' => ProjectStatus::Active->value,
        ]);

        $project = Project::where('name', 'Launch MVP')->firstOrFail();

        $response->assertRedirect(route('projects.show', $project));
        $this->assertSame($user->id, $project->owner_id);
        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_t04_create_project_rolls_back_atomically_if_failure_occurs_mid_transaction(): void
    {
        $user = User::factory()->create();

        $failingLogger = $this->createMock(ActivityLogger::class);
        $failingLogger->method('logProject')
            ->willThrowException(new RuntimeException('Simulated activity failure'));

        $service = new ProjectService($failingLogger);

        try {
            $service->create($user, ['name' => 'Rollback Project']);
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException) {
            // Expected
        }

        $this->assertDatabaseMissing('projects', ['name' => 'Rollback Project']);
        $this->assertSame(0, \DB::table('project_user')->count());
    }

    public function test_t05_owner_can_invite_valid_user_by_public_id(): void
    {
        Notification::fake();

        $owner = User::factory()->create();
        $invitee = User::factory()->create(['public_id' => 'TF-INV999']);
        $project = Project::factory()->create(['owner_id' => $owner->id]);

        $response = $this->actingAs($owner)->post(route('projects.invitations.store', $project), [
            'public_id' => 'tf-inv999',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('invitations', [
            'project_id' => $project->id,
            'inviter_id' => $owner->id,
            'invitee_id' => $invitee->id,
            'status' => InvitationStatus::Pending->value,
        ]);

        Notification::assertSentTo($invitee, ProjectInvitationNotification::class);
    }

    public function test_t06_non_owner_cannot_invite_users(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $outsider = User::factory()->create();
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        $project->members()->attach($member->id, ['joined_at' => now()]);

        $this->actingAs($member)
            ->post(route('projects.invitations.store', $project), [
                'public_id' => $outsider->public_id,
            ])
            ->assertForbidden();
    }

    public function test_owner_cannot_invite_self_or_send_duplicate_pending_invitation(): void
    {
        $owner = User::factory()->create();
        $invitee = User::factory()->create();
        $project = Project::factory()->create(['owner_id' => $owner->id]);

        $this->actingAs($owner)
            ->post(route('projects.invitations.store', $project), [
                'public_id' => $owner->public_id,
            ])
            ->assertSessionHasErrors(['public_id']);

        $this->actingAs($owner)
            ->post(route('projects.invitations.store', $project), [
                'public_id' => $invitee->public_id,
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($owner)
            ->post(route('projects.invitations.store', $project), [
                'public_id' => $invitee->public_id,
            ])
            ->assertSessionHasErrors(['public_id']);
    }

    public function test_t07_invitee_accepts_invitation_and_creates_membership_once(): void
    {
        Notification::fake();

        $owner = User::factory()->create();
        $invitee = User::factory()->create();
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        $invitation = Invitation::factory()->create([
            'project_id' => $project->id,
            'inviter_id' => $owner->id,
            'invitee_id' => $invitee->id,
            'status' => InvitationStatus::Pending,
        ]);

        $this->actingAs($invitee)
            ->post(route('invitations.accept', $invitation))
            ->assertRedirect(route('projects.show', $project));

        $this->assertDatabaseHas('invitations', [
            'id' => $invitation->id,
            'status' => InvitationStatus::Accepted->value,
        ]);
        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $invitee->id,
        ]);

        Notification::assertSentTo($owner, InvitationRespondedNotification::class);

        // Re-accepting is forbidden because invitation is no longer pending
        $this->actingAs($invitee)
            ->post(route('invitations.accept', $invitation))
            ->assertForbidden();
    }

    public function test_t08_invitee_declines_invitation(): void
    {
        $owner = User::factory()->create();
        $invitee = User::factory()->create();
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        $invitation = Invitation::factory()->create([
            'project_id' => $project->id,
            'inviter_id' => $owner->id,
            'invitee_id' => $invitee->id,
            'status' => InvitationStatus::Pending,
        ]);

        $this->actingAs($invitee)
            ->post(route('invitations.decline', $invitation))
            ->assertRedirect(route('invitations.index'));

        $this->assertDatabaseHas('invitations', [
            'id' => $invitation->id,
            'status' => InvitationStatus::Declined->value,
        ]);
        $this->assertDatabaseMissing('project_user', [
            'project_id' => $project->id,
            'user_id' => $invitee->id,
        ]);
    }

    public function test_owner_can_archive_project_and_archived_project_blocks_mutations(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['owner_id' => $owner->id, 'status' => ProjectStatus::Active]);

        $this->actingAs($owner)
            ->post(route('projects.archive', $project))
            ->assertRedirect(route('projects.show', $project));

        $this->assertSame(ProjectStatus::Archived, $project->fresh()->status);

        $this->actingAs($owner)
            ->post(route('projects.sections.store', $project), ['name' => 'Blocked Section'])
            ->assertForbidden();
    }
}
