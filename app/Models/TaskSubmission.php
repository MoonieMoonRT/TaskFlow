<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use Database\Factories\TaskSubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'task_id',
    'submitted_by',
    'evidence_path',
    'evidence_original_name',
    'evidence_mime_type',
    'evidence_size',
    'note',
    'status',
    'review_note',
    'reviewed_by',
    'submitted_at',
    'reviewed_at',
    'evidence_deleted_at',
    'evidence_deleted_by',
])]
class TaskSubmission extends Model
{
    /** @use HasFactory<TaskSubmissionFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => SubmissionStatus::Pending->value,
    ];

    protected function casts(): array
    {
        return [
            'status' => SubmissionStatus::class,
            'evidence_size' => 'integer',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'evidence_deleted_at' => 'datetime',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function evidenceDeletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evidence_deleted_by');
    }

    public function isPending(): bool
    {
        return $this->status === SubmissionStatus::Pending;
    }

    public function isApproved(): bool
    {
        return $this->status === SubmissionStatus::Approved;
    }

    public function hasAvailableEvidence(): bool
    {
        return $this->evidence_deleted_at === null && ! empty($this->evidence_path);
    }

    public function formattedEvidenceSize(): string
    {
        $bytes = (int) $this->evidence_size;

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }
}
