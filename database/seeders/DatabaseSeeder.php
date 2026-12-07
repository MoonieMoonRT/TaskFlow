<?php

namespace Database\Seeders;

use App\Enums\InvitationStatus;
use App\Enums\ProjectStatus;
use App\Enums\SubmissionStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\TaskChecklist;
use App\Models\TaskComment;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Models\WorkSection;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $owner = User::firstOrCreate(
            ['email' => 'owner@taskflow.test'],
            [
                'public_id' => 'TF-OWN101',
                'name' => 'Aria Pratama',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        $dev = User::firstOrCreate(
            ['email' => 'member@taskflow.test'],
            [
                'public_id' => 'TF-DEV202',
                'name' => 'Bima Kusuma',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        $designer = User::firstOrCreate(
            ['email' => 'designer@taskflow.test'],
            [
                'public_id' => 'TF-DSN303',
                'name' => 'Citra Lestari',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        $project = Project::firstOrCreate(
            ['name' => 'Website Revamp Q4', 'owner_id' => $owner->id],
            [
                'description' => 'Modernize the marketing website, dashboard UI, and QA verification pipeline.',
                'start_date' => now()->subDays(10)->toDateString(),
                'deadline' => now()->addDays(20)->toDateString(),
                'status' => ProjectStatus::Active,
            ]
        );

        $project->members()->syncWithoutDetaching([
            $owner->id => ['joined_at' => now()->subDays(10)],
            $dev->id => ['joined_at' => now()->subDays(9)],
        ]);

        // Pending invitation for Citra
        Invitation::firstOrCreate(
            ['project_id' => $project->id, 'invitee_id' => $designer->id, 'status' => InvitationStatus::Pending],
            [
                'inviter_id' => $owner->id,
                'expires_at' => now()->addDays(14),
            ]
        );

        $frontend = WorkSection::firstOrCreate(
            ['project_id' => $project->id, 'name' => 'Frontend & UI'],
            ['description' => 'Blade components, responsive layouts, and Tailwind styling.', 'deadline' => now()->addDays(10)->toDateString(), 'position' => 1]
        );
        $backend = WorkSection::firstOrCreate(
            ['project_id' => $project->id, 'name' => 'Backend & API'],
            ['description' => 'Policies, services, and private evidence storage.', 'deadline' => now()->addDays(14)->toDateString(), 'position' => 2]
        );

        $frontend->members()->syncWithoutDetaching([$owner->id, $dev->id]);
        $backend->members()->syncWithoutDetaching([$dev->id]);

        if (Task::where('work_section_id', $frontend->id)->doesntExist()) {
            $t1 = Task::create([
                'work_section_id' => $frontend->id,
                'creator_id' => $owner->id,
                'assignee_id' => $dev->id,
                'title' => 'Landing page hero & sticky notes grid',
                'description' => 'Implement responsive hero section with accessible contrast.',
                'priority' => TaskPriority::High,
                'status' => TaskStatus::Done,
                'deadline' => now()->subDays(2)->toDateString(),
                'completed_at' => now()->subDays(3),
            ]);

            $t2 = Task::create([
                'work_section_id' => $frontend->id,
                'creator_id' => $owner->id,
                'assignee_id' => $dev->id,
                'title' => 'Kanban board mobile scroll layout',
                'description' => 'Ensure 4-column board scrolls smoothly on tablet and mobile viewports.',
                'priority' => TaskPriority::Medium,
                'status' => TaskStatus::InReview,
                'deadline' => now()->addDays(3)->toDateString(),
            ]);

            $t3 = Task::create([
                'work_section_id' => $backend->id,
                'creator_id' => $dev->id,
                'assignee_id' => $dev->id,
                'title' => 'Private PNG evidence streaming controller',
                'description' => 'Authorize Owner and Assignee before streaming stored PNG files.',
                'priority' => TaskPriority::High,
                'status' => TaskStatus::InProgress,
                'deadline' => now()->subDay()->toDateString(), // Overdue demo task
            ]);

            Task::create([
                'work_section_id' => $backend->id,
                'creator_id' => $owner->id,
                'assignee_id' => $dev->id,
                'title' => 'Write authorization feature tests',
                'description' => 'Verify IDOR protection across projects, sections, and submissions.',
                'priority' => TaskPriority::Medium,
                'status' => TaskStatus::ToDo,
                'deadline' => now()->addDays(6)->toDateString(),
            ]);

            TaskChecklist::create(['task_id' => $t2->id, 'title' => 'Test 375px mobile viewport', 'is_completed' => true]);
            TaskChecklist::create(['task_id' => $t2->id, 'title' => 'Verify keyboard focus rings', 'is_completed' => true]);
            TaskComment::create(['task_id' => $t2->id, 'user_id' => $dev->id, 'comment' => 'Uploaded updated screenshot for mobile board layout.']);

            // Store a tiny valid 1x1 PNG on private disk for demo review preview
            $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
            $evidencePath = "submissions/{$project->id}/{$t2->id}/demo-evidence.png";
            Storage::disk('local')->put($evidencePath, $pngBinary);

            TaskSubmission::create([
                'task_id' => $t2->id,
                'submitted_by' => $dev->id,
                'evidence_path' => $evidencePath,
                'evidence_original_name' => 'kanban-mobile-preview.png',
                'evidence_mime_type' => 'image/png',
                'evidence_size' => strlen($pngBinary),
                'note' => 'Completed responsive Kanban board and verified horizontal scroll.',
                'status' => SubmissionStatus::Pending,
                'submitted_at' => now()->subHours(4),
            ]);

            TaskSubmission::create([
                'task_id' => $t1->id,
                'submitted_by' => $dev->id,
                'evidence_path' => "submissions/{$project->id}/{$t1->id}/hero-final.png",
                'evidence_original_name' => 'hero-final.png',
                'evidence_mime_type' => 'image/png',
                'evidence_size' => 14200,
                'note' => 'Hero section approved and cleaned up.',
                'status' => SubmissionStatus::Approved,
                'review_note' => 'Looks sharp and clean!',
                'reviewed_by' => $owner->id,
                'submitted_at' => now()->subDays(4),
                'reviewed_at' => now()->subDays(3),
                'evidence_deleted_at' => now()->subDays(3),
                'evidence_deleted_by' => $owner->id,
            ]);

            TaskActivity::create(['task_id' => $t2->id, 'user_id' => $dev->id, 'action' => 'submission_submitted', 'description' => "{$dev->name} submitted \"{$t2->title}\" for review with PNG evidence."]);
            ProjectActivity::create(['project_id' => $project->id, 'user_id' => $owner->id, 'action' => 'project_created', 'description' => "{$owner->name} created project \"{$project->name}\"."]);
            ProjectActivity::create(['project_id' => $project->id, 'user_id' => $dev->id, 'task_id' => $t2->id, 'action' => 'submission_submitted', 'description' => "{$dev->name} submitted \"{$t2->title}\" for review with PNG evidence."]);
        }
    }
}
