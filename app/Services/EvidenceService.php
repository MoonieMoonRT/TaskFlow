<?php

namespace App\Services;

use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EvidenceService
{
    private const DISK = 'local';

    public function __construct(public ActivityLogger $activityLogger) {}

    /**
     * Validate actual PNG image content and store it on the private disk.
     *
     * @return array{path: string, original_name: string, mime_type: string, size: int}
     */
    public function storePng(UploadedFile $file, Task $task): array
    {
        $realPath = $file->getRealPath();
        $imageInfo = $realPath !== false ? @getimagesize($realPath) : false;

        if ($imageInfo === false || $imageInfo[2] !== IMAGETYPE_PNG) {
            throw ValidationException::withMessages([
                'evidence' => 'The uploaded file must be a valid PNG image.',
            ]);
        }

        $task->loadMissing('workSection');
        $directory = sprintf('submissions/%d/%d', $task->workSection->project_id, $task->id);
        $filename = Str::uuid()->toString().'.png';
        $storedPath = $file->storeAs($directory, $filename, self::DISK);

        if ($storedPath === false) {
            throw ValidationException::withMessages([
                'evidence' => 'Failed to store evidence file. Please try again.',
            ]);
        }

        return [
            'path' => $storedPath,
            'original_name' => $file->getClientOriginalName() ?: $filename,
            'mime_type' => 'image/png',
            'size' => (int) $file->getSize(),
        ];
    }

    public function deleteStoredPath(string $path): void
    {
        Storage::disk(self::DISK)->delete($path);
    }

    public function download(TaskSubmission $submission): StreamedResponse
    {
        $disk = Storage::disk(self::DISK);

        if (! $submission->hasAvailableEvidence() || ! $disk->exists($submission->evidence_path)) {
            abort(404, 'Evidence file is no longer available.');
        }

        return $disk->download(
            $submission->evidence_path,
            $submission->evidence_original_name,
            [
                'Content-Type' => 'image/png',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function preview(TaskSubmission $submission): BinaryFileResponse
    {
        $disk = Storage::disk(self::DISK);

        if (! $submission->hasAvailableEvidence() || ! $disk->exists($submission->evidence_path)) {
            abort(404, 'Evidence file is no longer available.');
        }

        return response()->file($disk->path($submission->evidence_path), [
            'Content-Type' => 'image/png',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    /**
     * Delete physical evidence file while keeping submission audit metadata.
     *
     * @return bool True if a physical file existed and was deleted, false if already missing.
     */
    public function deleteEvidence(TaskSubmission $submission, User $actor): bool
    {
        $submission->loadMissing('task.workSection.project');
        $disk = Storage::disk(self::DISK);
        $fileExisted = $disk->exists($submission->evidence_path);

        if ($fileExisted) {
            $deleted = $disk->delete($submission->evidence_path);

            if (! $deleted) {
                throw ValidationException::withMessages([
                    'evidence' => 'Unable to delete the evidence file from storage.',
                ]);
            }
        }

        DB::transaction(function () use ($submission, $actor, $fileExisted): void {
            $submission->update([
                'evidence_deleted_at' => now(),
                'evidence_deleted_by' => $actor->id,
            ]);

            $detail = $fileExisted
                ? "{$actor->name} deleted evidence file ({$submission->evidence_original_name}) for \"{$submission->task->title}\"."
                : "{$actor->name} marked missing evidence file ({$submission->evidence_original_name}) as deleted for \"{$submission->task->title}\".";

            $this->activityLogger->logTask(
                $submission->task,
                $actor,
                'evidence_deleted',
                $detail
            );
        });

        return $fileExisted;
    }
}
