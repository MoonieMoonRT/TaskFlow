<?php

namespace Tests\Feature;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkSection;
use App\Notifications\SectionAssignedNotification;
use App\Notifications\TaskAssignedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class WorkSectionAndTaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_t09_owner_can_create_work_section(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['owner_id' => $owner->id]);

        $this->actingAs($owner)
            ->post(route('projects.sections.store', $project), [
                'name' => 'UI/UX Design',
                'description' => 'Wireframes and design tokens',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('work_sections', [
            'project_id' => $project->id,
            'name' => 'UI/UX Design',
        ]);
    }

    public function test_t10_owner_can_assign_project_member_to_section(): void
    {
        Notification::fake();

        $owner = User::factory()->create();
        $member = User::factory()->create();
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        $project->members()->attach($member->id, ['joined_at' => now()]);
        $section = WorkSection::factory()->create(['project_id' => $project->id]);

        $this->actingAs($owner)
            ->post(route('sections.members.store', $section), [
                'user_id' => $member->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('work_section_user', [
            'work_section_id' => $section->id,
            'user_id' => $member->id,
        ]);

        Notification::assertSentTo($member, SectionAssignedNotification::class);
    }

    public function test_t11_assigning_non_project_member_to_section_is_rejected(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        $section = WorkSection::factory()->create(['project_id' => $project->id]);

        $this->actingAs($owner)
            ->post(route('sections.members.store', $section), [
                'user_id' => $outsider->id,
            ])
            ->assertSessionHasErrors(['user_id']);

        $this->assertDatabaseMissing('work_section_user', [
            'work_section_id' => $section->id,
            'user_id' => $outsider->id,
        ]);
    }

    public function test_t12_section_member_can_create_task_in_assigned_section(): void
    {
        Notification::fake();

        $owner = User::factory()->create();
        $member = User::factory()->create();
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        $project->members()->attach($member->id, ['joined_at' => now()]);
        $section = WorkSection::factory()->create(['project_id' => $project->id]);
        $section->members()->attach([$owner->id, $member->id]);

        $this->actingAs($member)
            ->post(route('sections.tasks.store', $section), [
                'title' => 'Build Kanban cards',
                'description' => 'Sticky note cards for board',
                'assignee_id' => $owner->id,
                'priority' => TaskPriority::High->value,
                'deadline' => now()->addDays(5)->toDateString(),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('tasks', [
            'work_section_id' => $section->id,
            'creator_id' => $member->id,
            'assignee_id' => $owner->id,
            'title' => 'Build Kanban cards',
            'status' => TaskStatus::ToDo->value,
        ]);

        Notification::assertSentTo($owner, TaskAssignedNotification::class);
    }

    public function test_t13_assigning_task_to_non_section_member_is_rejected(): void
    {
        $owner = User::factory()->create();
        $projectMember = User::factory()->create();
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        $project->members()->attach($projectMember->id, ['joined_at' => now()]);
        $section = WorkSection::factory()->create(['project_id' => $project->id]);
        $section->members()->attach($owner->id);

        // $projectMember is in the project, NOT in $section
        $this->actingAs($owner)
            ->post(route('sections.tasks.store', $section), [
                'title' => 'Restricted Task',
                'assignee_id' => $projectMember->id,
                'priority' => TaskPriority::Medium->value,
            ])
            ->assertSessionHasErrors(['assignee_id']);

        $this->assertDatabaseMissing('tasks', ['title' => 'Restricted Task']);
    }

    public function test_section_with_active_tasks_cannot_be_deleted_and_status_cannot_skip_to_done(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        $section = WorkSection::factory()->create(['project_id' => $project->id]);
        $section->members()->attach($owner->id);
        $task = Task::factory()->create([
            'work_section_id' => $section->id,
            'creator_id' => $owner->id,
            'assignee_id' => $owner->id,
            'status' => TaskStatus::ToDo,
        ]);

        $this->actingAs($owner)
            ->delete(route('sections.destroy', $section))
            ->assertSessionHasErrors(['section']);

        $this->assertNotSoftDeleted('work_sections', ['id' => $section->id]);

        $this->actingAs($owner)
            ->patch(route('tasks.status', $task), [
                'status' => TaskStatus::Done->value,
            ])
            ->assertSessionHasErrors(['status']);

        $this->assertSame(TaskStatus::ToDo, $task->fresh()->status);
    }
}
