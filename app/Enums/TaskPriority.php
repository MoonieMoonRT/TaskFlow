<?php

namespace App\Enums;

enum TaskPriority: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Low',
            self::Medium => 'Medium',
            self::High => 'High',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Low => 'bg-stone-100 text-muted border-stone-300',
            self::Medium => 'bg-amber-50 text-amber-800 border-amber-300',
            self::High => 'bg-rose-100 text-rose-800 border-rose-300',
        };
    }
}
