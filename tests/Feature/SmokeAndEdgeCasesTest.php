<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskChecklist;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Models\WorkSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SmokeAndEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_primary_and_project_views_render_without_errors_or_lazy_loading(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $member = User::factory()->create();
        $invitee = User::factory()->create();

        $project = Project::factory()->create(['owner_id' => $owner->id]);
        $project->members()->attach($member->id, ['joined_at' => now()]);

        Invitation::factory()->create([
            'project_id' => $project->id,
            'inviter_id' => $owner->id,
            'invitee_id' => $invitee->id,
        ]);

        $section = WorkSection::factory()->create(['project_id' => $project->id]);
        $section->members()->attach([$owner->id, $member->id]);

        $task = Task::factory()->create([
            'work_section_id' => $section->id,
            'creator_id' => $owner->id,
            'assignee_id' => $member->id,
            'status' => TaskStatus::InProgress,
        ]);

        // Submit PNG so review queue & preview routes are populated
        $png = UploadedFile::fake()->image('screen.png', 120, 120);
        $this->actingAs($member)->post(route('tasks.submissions.store', $task), [
            'evidence' => $png,
            'note' => 'Ready for review',
        ])->assertRedirect(route('tasks.show', $task));

        $submission = TaskSubmission::firstOrFail();

        // Owner views
        $this->actingAs($owner)->get(route('dashboard'))->assertOk();
        $this->actingAs($owner)->get(route('tasks.my'))->assertOk();
        $this->actingAs($owner)->get(route('tasks.my', ['view' => 'board']))->assertOk();
        $this->actingAs($owner)->get(route('projects.index'))->assertOk();
        $this->actingAs($owner)->get(route('projects.create'))->assertOk();
        $this->actingAs($owner)->get(route('projects.show', $project))->assertOk();
        $this->actingAs($owner)->get(route('projects.edit', $project))->assertOk();
        $this->actingAs($owner)->get(route('projects.board', $project))->assertOk();
        $this->actingAs($owner)->get(route('projects.members.index', $project))->assertOk();
        $this->actingAs($owner)->get(route('projects.sections.index', $project))->assertOk();
        $this->actingAs($owner)->get(route('projects.sections.show', [$project, $section]))->assertOk();
        $this->actingAs($owner)->get(route('projects.team-dashboard', $project))->assertOk();
        $this->actingAs($owner)->get(route('projects.activity', $project))->assertOk();
        $this->actingAs($owner)->get(route('projects.reviews.index', $project))->assertOk();
        $this->actingAs($owner)->get(route('submissions.show', $submission))->assertOk();
        $this->actingAs($owner)->get(route('submissions.evidence.preview', $submission))->assertOk();
        $this->actingAs($owner)->get(route('tasks.show', $task))->assertOk();
        $this->actingAs($owner)->get(route('notifications.index'))->assertOk();

        // Invitee views
        $this->actingAs($invitee)->get(route('invitations.index'))->assertOk();
        $this->actingAs($invitee)->get(route('notifications.index'))->assertOk();
    }

    public function test_owner_cannot_self_review_own_submission(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        $section = WorkSection::factory()->create(['project_id' => $project->id]);
        $section->members()->attach($owner->id);

        $task = Task::factory()->create([
            'work_section_id' => $section->id,
            'creator_id' => $owner->id,
            'assignee_id' => $owner->id,
            'status' => TaskStatus::InProgress,
        ]);

        $png = UploadedFile::fake()->image('self.png', 100, 100);
        $this->actingAs($owner)->post(route('tasks.submissions.store', $task), ['evidence' => $png]);
        $submission = TaskSubmission::firstOrFail();

        $this->actingAs($owner)
            ->post(route('submissions.approve', $submission))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('submissions.show', $submission))
            ->assertOk()
            ->assertSee('Self-review blocked');
    }

    public function test_scoped_section_route_blocks_cross_project_idor(): void
    {
        $owner = User::factory()->create();
        $projectA = Project::factory()->create(['owner_id' => $owner->id]);
        $projectB = Project::factory()->create(['owner_id' => $owner->id]);
        $sectionB = WorkSection::factory()->create(['project_id' => $projectB->id]);

        $this->actingAs($owner)
            ->get(route('projects.sections.show', [$projectA, $sectionB]))
            ->assertNotFound();
    }

    public function test_task_comments_checklists_reopen_and_member_removal(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        $project->members()->attach($member->id, ['joined_at' => now()]);
        $section = WorkSection::factory()->create(['project_id' => $project->id]);
        $section->members()->attach([$owner->id, $member->id]);

        $task = Task::factory()->create([
            'work_section_id' => $section->id,
            'creator_id' => $owner->id,
            'assignee_id' => $member->id,
            'status' => TaskStatus::Done,
            'completed_at' => now(),
        ]);

        // Comment
        $this->actingAs($member)
            ->post(route('tasks.comments.store', $task), ['comment' => 'Checked final output.'])
            ->assertRedirect();
        $this->assertDatabaseHas('task_comments', ['task_id' => $task->id, 'user_id' => $member->id]);

        // Checklist add & toggle
        $this->actingAs($owner)
            ->post(route('tasks.checklists.store', $task), ['title' => 'Verify responsive table'])
            ->assertRedirect();
        $checklist = TaskChecklist::firstOrFail();
        $this->actingAs($member)
            ->patch(route('tasks.checklists.toggle', [$task, $checklist]))
            ->assertRedirect();
        $this->assertTrue($checklist->fresh()->is_completed);

        // Reopen completed task by Owner
        $this->actingAs($owner)
            ->post(route('tasks.reopen', $task))
            ->assertRedirect(route('tasks.show', $task));
        $this->assertSame(TaskStatus::InProgress, $task->fresh()->status);

        // Remove member from project also detaches from section while keeping task history
        $this->actingAs($owner)
            ->delete(route('projects.members.destroy', [$project, $member]))
            ->assertRedirect();
        $this->assertDatabaseMissing('project_user', ['project_id' => $project->id, 'user_id' => $member->id]);
        $this->assertDatabaseMissing('work_section_user', ['work_section_id' => $section->id, 'user_id' => $member->id]);
        $this->assertDatabaseHas('tasks', ['id' => $task->id]);
    }
}
