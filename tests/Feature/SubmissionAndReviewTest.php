<?php

namespace Tests\Feature;

use App\Enums\SubmissionStatus;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Models\WorkSection;
use App\Notifications\SubmissionReviewedNotification;
use App\Notifications\SubmissionSubmittedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SubmissionAndReviewTest extends TestCase
{
    use RefreshDatabase;

    private function setupTaskFixture(): array
    {
        $owner = User::factory()->create();
        $assignee = User::factory()->create();
        $otherMember = User::factory()->create();

        $project = Project::factory()->create(['owner_id' => $owner->id]);
        $project->members()->attach([
            $assignee->id => ['joined_at' => now()],
            $otherMember->id => ['joined_at' => now()],
        ]);

        $section = WorkSection::factory()->create(['project_id' => $project->id]);
        $section->members()->attach([$assignee->id, $otherMember->id]);

        $task = Task::factory()->create([
            'work_section_id' => $section->id,
            'creator_id' => $owner->id,
            'assignee_id' => $assignee->id,
            'status' => TaskStatus::InProgress,
        ]);

        return compact('owner', 'assignee', 'otherMember', 'project', 'section', 'task');
    }

    public function test_t14_assignee_submits_valid_png_and_task_becomes_in_review(): void
    {
        Storage::fake('local');
        Notification::fake();

        ['owner' => $owner, 'assignee' => $assignee, 'task' => $task] = $this->setupTaskFixture();
        $png = UploadedFile::fake()->image('result.png', 200, 120);

        $this->actingAs($assignee)
            ->post(route('tasks.submissions.store', $task), [
                'evidence' => $png,
                'note' => 'Implemented and tested locally.',
            ])
            ->assertRedirect(route('tasks.show', $task));

        $task->refresh();
        $submission = TaskSubmission::where('task_id', $task->id)->firstOrFail();

        $this->assertSame(TaskStatus::InReview, $task->status);
        $this->assertSame(SubmissionStatus::Pending, $submission->status);
        $this->assertSame('image/png', $submission->evidence_mime_type);
        Storage::disk('local')->assertExists($submission->evidence_path);

        Notification::assertSentTo($owner, SubmissionSubmittedNotification::class);
    }

    public function test_t15_non_png_upload_is_rejected(): void
    {
        Storage::fake('local');

        ['assignee' => $assignee, 'task' => $task] = $this->setupTaskFixture();
        $jpg = UploadedFile::fake()->image('photo.jpg', 200, 120);
        $pdf = UploadedFile::fake()->create('report.pdf', 100, 'application/pdf');

        $this->actingAs($assignee)
            ->post(route('tasks.submissions.store', $task), ['evidence' => $jpg])
            ->assertSessionHasErrors(['evidence']);

        $this->actingAs($assignee)
            ->post(route('tasks.submissions.store', $task), ['evidence' => $pdf])
            ->assertSessionHasErrors(['evidence']);

        $this->assertDatabaseCount('task_submissions', 0);
        $this->assertSame(TaskStatus::InProgress, $task->fresh()->status);
    }

    public function test_t16_png_exceeding_2mb_is_rejected(): void
    {
        Storage::fake('local');

        ['assignee' => $assignee, 'task' => $task] = $this->setupTaskFixture();
        $oversized = UploadedFile::fake()->create('huge.png', 2049, 'image/png');

        $this->actingAs($assignee)
            ->post(route('tasks.submissions.store', $task), ['evidence' => $oversized])
            ->assertSessionHasErrors(['evidence']);

        $this->assertDatabaseCount('task_submissions', 0);
    }

    public function test_t17_non_assignee_cannot_submit_task(): void
    {
        Storage::fake('local');

        ['otherMember' => $otherMember, 'task' => $task] = $this->setupTaskFixture();
        $png = UploadedFile::fake()->image('proof.png', 100, 100);

        $this->actingAs($otherMember)
            ->post(route('tasks.submissions.store', $task), ['evidence' => $png])
            ->assertForbidden();
    }

    public function test_t18_and_t22_only_owner_can_approve_and_task_becomes_done(): void
    {
        Storage::fake('local');
        Notification::fake();

        ['owner' => $owner, 'assignee' => $assignee, 'otherMember' => $otherMember, 'task' => $task] = $this->setupTaskFixture();
        $png = UploadedFile::fake()->image('proof.png', 100, 100);

        $this->actingAs($assignee)->post(route('tasks.submissions.store', $task), ['evidence' => $png]);
        $submission = TaskSubmission::firstOrFail();

        // T-22: Member cannot approve
        $this->actingAs($otherMember)
            ->post(route('submissions.approve', $submission))
            ->assertForbidden();

        // T-18: Owner approves
        $this->actingAs($owner)
            ->post(route('submissions.approve', $submission), ['review_note' => 'Verified!'])
            ->assertRedirect(route('submissions.show', $submission));

        $submission->refresh();
        $task->refresh();

        $this->assertSame(SubmissionStatus::Approved, $submission->status);
        $this->assertSame($owner->id, $submission->reviewed_by);
        $this->assertNotNull($submission->reviewed_at);
        $this->assertSame(TaskStatus::Done, $task->status);
        $this->assertNotNull($task->completed_at);

        Notification::assertSentTo($assignee, SubmissionReviewedNotification::class);
    }

    public function test_t19_t20_t21_revision_requires_reason_keeps_history_and_allows_resubmission(): void
    {
        Storage::fake('local');

        ['owner' => $owner, 'assignee' => $assignee, 'task' => $task] = $this->setupTaskFixture();
        $firstPng = UploadedFile::fake()->image('v1.png', 100, 100);

        $this->actingAs($assignee)->post(route('tasks.submissions.store', $task), [
            'evidence' => $firstPng,
            'note' => 'First attempt',
        ]);
        $firstSubmission = TaskSubmission::firstOrFail();

        // T-19: Request Revision without reason is rejected
        $this->actingAs($owner)
            ->post(route('submissions.revision', $firstSubmission), ['review_note' => ''])
            ->assertSessionHasErrors(['review_note']);

        // T-20: Request Revision with reason returns task to In Progress
        $this->actingAs($owner)
            ->post(route('submissions.revision', $firstSubmission), [
                'review_note' => 'Button alignment is off on mobile.',
            ])
            ->assertRedirect(route('submissions.show', $firstSubmission));

        $this->assertSame(SubmissionStatus::RevisionRequested, $firstSubmission->fresh()->status);
        $this->assertSame(TaskStatus::InProgress, $task->fresh()->status);

        // T-21: Assignee submits new revision; old submission remains intact
        $secondPng = UploadedFile::fake()->image('v2.png', 100, 100);
        $this->actingAs($assignee)->post(route('tasks.submissions.store', $task), [
            'evidence' => $secondPng,
            'note' => 'Fixed mobile alignment.',
        ]);

        $this->assertDatabaseCount('task_submissions', 2);
        $this->assertSame(SubmissionStatus::RevisionRequested, $firstSubmission->fresh()->status);
        $this->assertSame(TaskStatus::InReview, $task->fresh()->status);
    }

    public function test_t23_download_keeps_file_and_owner_delete_removes_file_but_preserves_metadata(): void
    {
        Storage::fake('local');

        ['owner' => $owner, 'assignee' => $assignee, 'task' => $task] = $this->setupTaskFixture();
        $png = UploadedFile::fake()->image('final.png', 100, 100);

        $this->actingAs($assignee)->post(route('tasks.submissions.store', $task), ['evidence' => $png]);
        $submission = TaskSubmission::firstOrFail();

        // Cannot delete evidence before approval
        $this->actingAs($owner)
            ->delete(route('submissions.evidence.destroy', $submission))
            ->assertForbidden();

        // Approve
        $this->actingAs($owner)->post(route('submissions.approve', $submission));

        // Download keeps file intact (BR-25)
        $this->actingAs($owner)
            ->get(route('submissions.evidence.download', $submission))
            ->assertOk();
        Storage::disk('local')->assertExists($submission->evidence_path);

        // Outsider cannot download evidence
        $outsider = User::factory()->create();
        $this->actingAs($outsider)
            ->get(route('submissions.evidence.download', $submission))
            ->assertForbidden();

        // Delete removes physical file, preserves record & sets evidence_deleted_at
        $this->actingAs($owner)
            ->delete(route('submissions.evidence.destroy', $submission))
            ->assertRedirect();

        Storage::disk('local')->assertMissing($submission->evidence_path);
        $submission->refresh();
        $this->assertNotNull($submission->evidence_deleted_at);
        $this->assertSame($owner->id, $submission->evidence_deleted_by);
        $this->assertSame('final.png', $submission->evidence_original_name);
    }
}
