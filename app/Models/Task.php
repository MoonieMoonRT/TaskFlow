<?php

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'work_section_id',
    'creator_id',
    'assignee_id',
    'title',
    'description',
    'priority',
    'status',
    'deadline',
    'position',
    'completed_at',
])]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory, SoftDeletes;

    protected $attributes = [
        'priority' => TaskPriority::Medium->value,
        'status' => TaskStatus::ToDo->value,
        'position' => 0,
    ];

    protected function casts(): array
    {
        return [
            'priority' => TaskPriority::class,
            'status' => TaskStatus::class,
            'deadline' => 'date',
            'position' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    public function workSection(): BelongsTo
    {
        return $this->belongsTo(WorkSection::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(TaskSubmission::class)->latest('submitted_at')->latest('id');
    }

    public function latestSubmission(): HasOne
    {
        return $this->hasOne(TaskSubmission::class)->latestOfMany('id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TaskComment::class)->oldest();
    }

    public function checklists(): HasMany
    {
        return $this->hasMany(TaskChecklist::class)->orderBy('id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(TaskActivity::class)->latest();
    }

    public function isOverdue(): bool
    {
        return $this->deadline !== null
            && $this->status !== TaskStatus::Done
            && $this->deadline->lt(today());
    }

    public function isDueSoon(int $days = 2): bool
    {
        return $this->deadline !== null
            && $this->status !== TaskStatus::Done
            && ! $this->isOverdue()
            && $this->deadline->lte(today()->addDays($days));
    }

    public function canBeSubmitted(): bool
    {
        return in_array($this->status, [TaskStatus::ToDo, TaskStatus::InProgress], true);
    }
}
