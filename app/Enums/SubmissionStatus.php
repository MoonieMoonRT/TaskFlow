<?php

namespace App\Enums;

enum SubmissionStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case RevisionRequested = 'revision_requested';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending Review',
            self::Approved => 'Approved',
            self::RevisionRequested => 'Revision Requested',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-note-pink text-ink border-rose-300',
            self::Approved => 'bg-note-sage text-ink border-emerald-300',
            self::RevisionRequested => 'bg-note-yellow text-ink border-amber-300',
        };
    }
}
