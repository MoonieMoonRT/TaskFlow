<?php

namespace App\Enums;

enum TaskStatus: string
{
    case ToDo = 'to_do';
    case InProgress = 'in_progress';
    case InReview = 'in_review';
    case Done = 'done';

    public function label(): string
    {
        return match ($this) {
            self::ToDo => 'To Do',
            self::InProgress => 'In Progress',
            self::InReview => 'In Review',
            self::Done => 'Done',
        };
    }

    public function noteClasses(): string
    {
        return match ($this) {
            self::ToDo => 'bg-note-yellow/75 border-amber-300/80',
            self::InProgress => 'bg-note-lavender/75 border-violet-300/80',
            self::InReview => 'bg-note-pink/75 border-rose-300/80',
            self::Done => 'bg-note-sage/75 border-emerald-300/80',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::ToDo => 'bg-note-yellow text-ink border-amber-300',
            self::InProgress => 'bg-note-lavender text-ink border-violet-300',
            self::InReview => 'bg-note-pink text-ink border-rose-300',
            self::Done => 'bg-note-sage text-ink border-emerald-300',
        };
    }
}
