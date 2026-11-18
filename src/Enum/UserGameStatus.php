<?php

namespace App\Enum;

enum UserGameStatus: string
{
    case BACKLOG = 'backlog';
    case IN_PROGRESS = 'in_progress';
    case COMPLETED = 'completed';
    case ABANDONED = 'abandoned';

    public function label(): string
    {
        return match ($this) {
            self::BACKLOG => 'À faire (Backlog)',
            self::IN_PROGRESS => 'En cours',
            self::COMPLETED => 'Terminé',
            self::ABANDONED => 'Abandonné',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::BACKLOG => 'À faire',
            self::IN_PROGRESS => 'En cours',
            self::COMPLETED => 'Terminé',
            self::ABANDONED => 'Abandonné',
        };
    }
}
