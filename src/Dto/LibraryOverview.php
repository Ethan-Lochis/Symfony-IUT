<?php

namespace App\Dto;

use App\Entity\UserGame;

final readonly class LibraryOverview
{
    /**
     * @param UserGame[] $userGames
     * @param array<int, GameAchievementStats> $gameStats
     * @param array<string, int> $statusCounts
     */
    public function __construct(
        public array $userGames,
        public array $gameStats,
        public array $statusCounts,
    ) {
    }
}
