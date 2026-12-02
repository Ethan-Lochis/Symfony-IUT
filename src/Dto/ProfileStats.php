<?php

namespace App\Dto;

final readonly class ProfileStats
{
    public function __construct(
        public int $totalGames,
        public int $totalAchievementsUnlocked,
        public int $totalAchievementsPossible,
        public int $completed100PercentGames,
        public int $globalCompletionPercent,
    ) {
    }
}
