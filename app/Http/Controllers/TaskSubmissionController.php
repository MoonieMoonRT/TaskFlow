<?php

namespace App\Http\Controllers;

use App\Enums\SubmissionStatus;
use App\Http\Requests\RequestRevisionRequest;
use App\Http\Requests\StoreTaskSubmissionRequest;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Services\EvidenceService;
use App\Services\TaskSubmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TaskSubmissionController extends Controller
{
    public function __construct(
        public TaskSubmissionService $submissionService,
        public EvidenceService $evidenceService
    ) {}

    public function store(StoreTaskSubmissionRequest $request, Task $task): RedirectResponse
    {
        $this->submissionService->submit(
            $task,
            $request->user(),
            $request->file('evidence'),
            $request->validated('note')
        );

        return redirect()->route('tasks.show', $task)
            ->with('status', 'Task submitted for Owner review!');
    }

    public function reviews(Project $project): View
    {
        Gate::authorize('viewReviewQueue', $project);

        $pendingSubmissions = TaskSubmission::query()
            ->where('status', SubmissionStatus::Pending->value)
            ->whereHas('task.workSection', fn ($q) => $q->where('project_id', $project->id))
            ->with(['task.workSection:id,project_id,name', 'submitter:id,name,public_id'])
            ->orderBy('submitted_at')
            ->get();

        $reviewedSubmissions = TaskSubmission::query()
            ->where('status', '!=', SubmissionStatus::Pending->value)
            ->whereHas('task.workSection', fn ($q) => $q->where('project_id', $project->id))
            ->with(['task.workSection:id,project_id,name', 'submitter:id,name,public_id', 'reviewer:id,name'])
            ->latest('reviewed_at')
            ->limit(25)
            ->get();

        return view('reviews.index', [
            'project' => $project,
            'pendingSubmissions' => $pendingSubmissions,
            'reviewedSubmissions' => $reviewedSubmissions,
        ]);
    }

    public function show(Request $request, TaskSubmission $submission): View
    {
        $submission->load([
            'task.workSection.project.owner:id,name,public_id',
            'task.assignee:id,name,public_id',
            'task.submissions.submitter:id,name,public_id',
            'task.submissions.reviewer:id,name,public_id',
            'submitter:id,name,public_id,email',
            'reviewer:id,name,public_id',
            'evidenceDeletedBy:id,name',
        ]);

        $project = $submission->task->workSection->project;
        Gate::authorize('viewReviewQueue', $project);

        return view('reviews.show', [
            'project' => $project,
            'submission' => $submission,
            'task' => $submission->task,
            'history' => $submission->task->submissions,
            'isSelfSubmission' => (int) $submission->submitted_by === (int) $request->user()->id,
            'canReview' => $request->user()->can('review', $submission),
            'canDeleteEvidence' => $request->user()->can('deleteEvidence', $submission),
        ]);
    }

    public function approve(Request $request, TaskSubmission $submission): RedirectResponse
    {
        Gate::authorize('review', $submission);

        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->submissionService->approve(
            $submission,
            $request->user(),
            $validated['review_note'] ?? null
        );

        return redirect()->route('submissions.show', $submission)
            ->with('status', 'Submission approved! Task is now Done. Choose how to handle the evidence file below.');
    }

    public function requestRevision(RequestRevisionRequest $request, TaskSubmission $submission): RedirectResponse
    {
        $this->submissionService->requestRevision(
            $submission,
            $request->user(),
            $request->validated('review_note')
        );

        return redirect()->route('submissions.show', $submission)
            ->with('status', 'Revision requested. Task has been returned to In Progress.');
    }

    public function downloadEvidence(TaskSubmission $submission): StreamedResponse
    {
        Gate::authorize('downloadEvidence', $submission);

        return $this->evidenceService->download($submission);
    }

    public function previewEvidence(TaskSubmission $submission): BinaryFileResponse
    {
        Gate::authorize('downloadEvidence', $submission);

        return $this->evidenceService->preview($submission);
    }

    public function deleteEvidence(Request $request, TaskSubmission $submission): RedirectResponse
    {
        Gate::authorize('deleteEvidence', $submission);

        $fileExisted = $this->evidenceService->deleteEvidence($submission, $request->user());

        $message = $fileExisted
            ? 'Evidence file deleted from private storage. Submission metadata has been preserved.'
            : 'Evidence file was already missing from storage. Submission metadata has been updated.';

        return back()->with('status', $message);
    }
}
