<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkSection;
use App\Services\ProjectProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAndProgressTest extends TestCase
{
    use RefreshDatabase;

    public function test_t24_user_cannot_access_unauthorized_project(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $project = Project::factory()->create(['owner_id' => $owner->id]);

        $this->actingAs($stranger)
            ->get(route('projects.show', $project))
            ->assertForbidden();
    }

    public function test_t25_personal_dashboard_only_shows_tasks_assigned_to_user(): void
    {
        $owner = User::factory()->create();
        $memberA = User::factory()->create();
        $memberB = User::factory()->create();

        $project = Project::factory()->create(['owner_id' => $owner->id]);
        $project->members()->attach([
            $memberA->id => ['joined_at' => now()],
            $memberB->id => ['joined_at' => now()],
        ]);
        $section = WorkSection::factory()->create(['project_id' => $project->id]);
        $section->members()->attach([$memberA->id, $memberB->id]);

        Task::factory()->create([
            'work_section_id' => $section->id,
            'creator_id' => $owner->id,
            'assignee_id' => $memberA->id,
            'title' => 'Member A Exclusive Task',
        ]);

        Task::factory()->create([
            'work_section_id' => $section->id,
            'creator_id' => $owner->id,
            'assignee_id' => $memberB->id,
            'title' => 'Member B Secret Task',
        ]);

        $this->actingAs($memberA)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Member A Exclusive Task')
            ->assertDontSee('Member B Secret Task');
    }

    public function test_t26_and_t27_team_dashboard_is_owner_only(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        $project->members()->attach($member->id, ['joined_at' => now()]);

        // T-27: Member rejected
        $this->actingAs($member)
            ->get(route('projects.team-dashboard', $project))
            ->assertForbidden();

        // T-26: Owner allowed
        $this->actingAs($owner)
            ->get(route('projects.team-dashboard', $project))
            ->assertOk()
            ->assertSee('Project Completion Progress');
    }

    public function test_t28_in_review_tasks_are_not_counted_as_done_in_progress_calculation(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        $section = WorkSection::factory()->create(['project_id' => $project->id]);
        $section->members()->attach($owner->id);

        Task::factory()->create([
            'work_section_id' => $section->id,
            'creator_id' => $owner->id,
            'assignee_id' => $owner->id,
            'status' => TaskStatus::Done,
        ]);

        Task::factory()->create([
            'work_section_id' => $section->id,
            'creator_id' => $owner->id,
            'assignee_id' => $owner->id,
            'status' => TaskStatus::InReview,
        ]);

        $service = app(ProjectProgressService::class);
        $metrics = $service->sectionMetrics($section);

        $this->assertSame(50, $metrics['percentage']);
        $this->assertSame(50, $service->projectProgress($project));
    }

    public function test_t29_empty_project_or_empty_section_never_divides_by_zero(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        $emptySection = WorkSection::factory()->create(['project_id' => $project->id]);

        $service = app(ProjectProgressService::class);
        $metrics = $service->sectionMetrics($emptySection);

        $this->assertNull($metrics['percentage']);
        $this->assertSame(0, $service->projectProgress($project));
    }

    public function test_t30_overdue_detection_marks_past_deadline_non_done_tasks(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        $section = WorkSection::factory()->create(['project_id' => $project->id]);
        $section->members()->attach($owner->id);

        $overdueTask = Task::factory()->create([
            'work_section_id' => $section->id,
            'creator_id' => $owner->id,
            'assignee_id' => $owner->id,
            'status' => TaskStatus::InProgress,
            'deadline' => today()->subDays(2),
        ]);

        $completedPastDeadline = Task::factory()->create([
            'work_section_id' => $section->id,
            'creator_id' => $owner->id,
            'assignee_id' => $owner->id,
            'status' => TaskStatus::Done,
            'deadline' => today()->subDays(2),
        ]);

        $this->assertTrue($overdueTask->isOverdue());
        $this->assertFalse($completedPastDeadline->isOverdue());

        $this->actingAs($owner)
            ->get(route('tasks.show', $overdueTask))
            ->assertOk()
            ->assertSee('OVERDUE');
    }
}
