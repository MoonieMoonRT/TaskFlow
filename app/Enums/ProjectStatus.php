<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case Planning = 'planning';
    case Active = 'active';
    case Completed = 'completed';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Planning => 'Planning',
            self::Active => 'Active',
            self::Completed => 'Completed',
            self::Archived => 'Archived',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Planning => 'bg-note-yellow text-ink border-amber-300',
            self::Active => 'bg-note-lavender text-ink border-violet-300',
            self::Completed => 'bg-note-sage text-ink border-emerald-300',
            self::Archived => 'bg-stone-200 text-muted border-stone-300',
        };
    }
}
