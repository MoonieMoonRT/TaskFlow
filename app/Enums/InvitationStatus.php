<?php

namespace App\Enums;

enum InvitationStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Accepted => 'Accepted',
            self::Declined => 'Declined',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-note-yellow text-ink border-amber-300',
            self::Accepted => 'bg-note-sage text-ink border-emerald-300',
            self::Declined => 'bg-note-pink text-ink border-rose-300',
            self::Cancelled => 'bg-stone-200 text-muted border-stone-300',
        };
    }
}
