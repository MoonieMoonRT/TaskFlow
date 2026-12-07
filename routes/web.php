<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectMemberController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskSubmissionController;
use App\Http\Controllers\WorkSectionController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }

    return view('welcome');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:sensitive');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Personal Dashboard & My Tasks
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/my-tasks', [DashboardController::class, 'myTasks'])->name('tasks.my');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    // Invitations
    Route::get('/invitations', [InvitationController::class, 'index'])->name('invitations.index');
    Route::post('/invitations/{invitation}/accept', [InvitationController::class, 'accept'])->name('invitations.accept');
    Route::post('/invitations/{invitation}/decline', [InvitationController::class, 'decline'])->name('invitations.decline');
    Route::post('/invitations/{invitation}/cancel', [InvitationController::class, 'cancel'])->name('invitations.cancel');

    // Projects
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
    Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::post('/projects/{project}/archive', [ProjectController::class, 'archive'])->name('projects.archive');
    Route::get('/projects/{project}/board', [ProjectController::class, 'board'])->name('projects.board');
    Route::get('/projects/{project}/team-dashboard', [ProjectController::class, 'teamDashboard'])->name('projects.team-dashboard');
    Route::get('/projects/{project}/activity', [ProjectController::class, 'activity'])->name('projects.activity');

    // Project Members & Invitations
    Route::get('/projects/{project}/members', [ProjectMemberController::class, 'index'])->name('projects.members.index');
    Route::delete('/projects/{project}/members/{user}', [ProjectMemberController::class, 'destroy'])->name('projects.members.destroy');
    Route::post('/projects/{project}/invitations', [InvitationController::class, 'store'])
        ->middleware('throttle:sensitive')
        ->name('projects.invitations.store');

    // Work Sections
    Route::get('/projects/{project}/sections', [WorkSectionController::class, 'index'])->name('projects.sections.index');
    Route::post('/projects/{project}/sections', [WorkSectionController::class, 'store'])->name('projects.sections.store');
    Route::get('/projects/{project}/sections/{section}', [WorkSectionController::class, 'show'])
        ->scopeBindings()
        ->name('projects.sections.show');
    Route::put('/sections/{section}', [WorkSectionController::class, 'update'])->name('sections.update');
    Route::delete('/sections/{section}', [WorkSectionController::class, 'destroy'])->name('sections.destroy');
    Route::post('/sections/{section}/members', [WorkSectionController::class, 'addMember'])->name('sections.members.store');
    Route::delete('/sections/{section}/members/{user}', [WorkSectionController::class, 'removeMember'])->name('sections.members.destroy');

    // Tasks
    Route::post('/sections/{section}/tasks', [TaskController::class, 'store'])->name('sections.tasks.store');
    Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
    Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.status');
    Route::post('/tasks/{task}/reopen', [TaskController::class, 'reopen'])->name('tasks.reopen');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    // Task Comments & Checklists
    Route::post('/tasks/{task}/comments', [TaskController::class, 'storeComment'])->name('tasks.comments.store');
    Route::post('/tasks/{task}/checklists', [TaskController::class, 'storeChecklist'])->name('tasks.checklists.store');
    Route::patch('/tasks/{task}/checklists/{checklist}/toggle', [TaskController::class, 'toggleChecklist'])->name('tasks.checklists.toggle');
    Route::delete('/tasks/{task}/checklists/{checklist}', [TaskController::class, 'destroyChecklist'])->name('tasks.checklists.destroy');

    // Task Submissions & Reviews
    Route::post('/tasks/{task}/submissions', [TaskSubmissionController::class, 'store'])->name('tasks.submissions.store');
    Route::get('/projects/{project}/reviews', [TaskSubmissionController::class, 'reviews'])->name('projects.reviews.index');
    Route::get('/submissions/{submission}', [TaskSubmissionController::class, 'show'])->name('submissions.show');
    Route::post('/submissions/{submission}/approve', [TaskSubmissionController::class, 'approve'])->name('submissions.approve');
    Route::post('/submissions/{submission}/revision', [TaskSubmissionController::class, 'requestRevision'])->name('submissions.revision');
    Route::get('/submissions/{submission}/evidence', [TaskSubmissionController::class, 'downloadEvidence'])->name('submissions.evidence.download');
    Route::get('/submissions/{submission}/evidence/preview', [TaskSubmissionController::class, 'previewEvidence'])->name('submissions.evidence.preview');
    Route::delete('/submissions/{submission}/evidence', [TaskSubmissionController::class, 'deleteEvidence'])->name('submissions.evidence.destroy');
});
