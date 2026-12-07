<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['public_id', 'name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if (empty($user->public_id)) {
                $user->public_id = static::generateUniquePublicId();
            }
        });
    }

    public static function generateUniquePublicId(): string
    {
        $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

        do {
            $code = 'TF-';
            for ($i = 0; $i < 6; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (static::where('public_id', $code)->exists());

        return $code;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function ownedProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'owner_id');
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_user')
            ->withPivot('joined_at')
            ->withTimestamps();
    }

    public function workSections(): BelongsToMany
    {
        return $this->belongsToMany(WorkSection::class, 'work_section_user')
            ->withTimestamps();
    }

    public function sentInvitations(): HasMany
    {
        return $this->hasMany(Invitation::class, 'inviter_id');
    }

    public function receivedInvitations(): HasMany
    {
        return $this->hasMany(Invitation::class, 'invitee_id');
    }

    public function createdTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'creator_id');
    }

    public function assignedTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assignee_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(TaskSubmission::class, 'submitted_by');
    }

    public function reviewedSubmissions(): HasMany
    {
        return $this->hasMany(TaskSubmission::class, 'reviewed_by');
    }

    public function ownsProject(Project $project): bool
    {
        return (int) $project->owner_id === (int) $this->id;
    }

    public function isMemberOfProject(Project $project): bool
    {
        if ($this->ownsProject($project)) {
            return true;
        }

        if ($project->relationLoaded('members')) {
            return $project->members->contains('id', $this->id);
        }

        return $project->members()->where('users.id', $this->id)->exists();
    }

    public function isMemberOfSection(WorkSection $section): bool
    {
        if ($section->relationLoaded('members')) {
            return $section->members->contains('id', $this->id);
        }

        return $section->members()->where('users.id', $this->id)->exists();
    }
}
