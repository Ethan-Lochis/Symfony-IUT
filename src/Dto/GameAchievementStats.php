<?php

namespace App\Dto;

final readonly class GameAchievementStats
{
    public function __construct(
        public int $total,
        public int $unlocked,
        public int $percent,
    ) {
    }
}
