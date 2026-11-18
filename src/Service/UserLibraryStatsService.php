<?php

namespace App\Service;

use App\Entity\User;
use App\Enum\UserGameStatus;
use App\Entity\UserGame;
use App\Repository\AchievementRepository;
use App\Repository\UserAchievementRepository;
use App\Repository\UserGameRepository;

/**
 * Computes user game library and achievement progression statistics without N+1 queries.
 */
final readonly class UserLibraryStatsService
{
    public function __construct(
        private UserGameRepository $userGameRepository,
        private AchievementRepository $achievementRepository,
        private UserAchievementRepository $userAchievementRepository,
    ) {
    }

    /**
     * Returns the user's library games, per-game achievement stats, and status counts.
     *
     * @return array{
     *     userGames: UserGame[],
     *     gameStats: array<int, array{total: int, unlocked: int, percent: int}>,
     *     statusCounts: array{all: int, backlog: int, in_progress: int, completed: int, abandoned: int},
     * }
     */
    public function getLibraryOverview(User $user): array
    {
        ['userGames' => $userGames, 'totalByGame' => $totalByGame, 'unlockedByGame' => $unlockedByGame] = $this->loadUserGameAchievementCounts($user);

        $statusCounts = [
            'all' => count($userGames),
            UserGameStatus::BACKLOG->value => 0,
            UserGameStatus::IN_PROGRESS->value => 0,
            UserGameStatus::COMPLETED->value => 0,
            UserGameStatus::ABANDONED->value => 0,
        ];

        $gameStats = [];

        foreach ($userGames as $ug) {
            $status = $ug->getStatus()->value;
            if (isset($statusCounts[$status])) {
                $statusCounts[$status]++;
            }

            $gameId = $ug->getGame()?->getId();
            if ($gameId === null) {
                continue;
            }

            $total = $totalByGame[$gameId] ?? 0;
            $unlocked = $unlockedByGame[$gameId] ?? 0;

            $gameStats[$gameId] = [
                'total' => $total,
                'unlocked' => $unlocked,
                'percent' => $total > 0 ? (int) round(($unlocked / $total) * 100) : 0,
            ];
        }

        return [
            'userGames' => $userGames,
            'gameStats' => $gameStats,
            'statusCounts' => $statusCounts,
        ];
    }

    /**
     * Returns aggregated progression KPIs for the user's profile page.
     *
     * @return array{
     *     totalGames: int,
     *     totalAchievementsUnlocked: int,
     *     totalAchievementsPossible: int,
     *     completed100PercentGames: int,
     *     globalCompletionPercent: int,
     * }
     */
    public function getProfileStats(User $user): array
    {
        ['userGames' => $userGames, 'gameIds' => $gameIds, 'totalByGame' => $totalByGame, 'unlockedByGame' => $unlockedByGame] = $this->loadUserGameAchievementCounts($user);

        $totalAchievementsPossible = 0;
        $completed100PercentGames = 0;

        foreach ($gameIds as $gameId) {
            $total = $totalByGame[$gameId] ?? 0;
            $unlocked = $unlockedByGame[$gameId] ?? 0;

            $totalAchievementsPossible += $total;
            if ($total > 0 && $unlocked === $total) {
                $completed100PercentGames++;
            }
        }

        $totalAchievementsUnlocked = array_sum($unlockedByGame);
        $globalCompletionPercent = $totalAchievementsPossible > 0
            ? (int) round(($totalAchievementsUnlocked / $totalAchievementsPossible) * 100)
            : 0;

        return [
            'totalGames' => count($userGames),
            'totalAchievementsUnlocked' => $totalAchievementsUnlocked,
            'totalAchievementsPossible' => $totalAchievementsPossible,
            'completed100PercentGames' => $completed100PercentGames,
            'globalCompletionPercent' => $globalCompletionPercent,
        ];
    }

    /**
     * @return array{
     *     userGames: UserGame[],
     *     gameIds: int[],
     *     totalByGame: array<int, int>,
     *     unlockedByGame: array<int, int>,
     * }
     */
    private function loadUserGameAchievementCounts(User $user): array
    {
        $userGames = $this->userGameRepository->findByUserWithGame($user);

        $gameIds = [];
        foreach ($userGames as $ug) {
            $gameId = $ug->getGame()?->getId();
            if ($gameId !== null) {
                $gameIds[] = $gameId;
            }
        }

        return [
            'userGames' => $userGames,
            'gameIds' => $gameIds,
            'totalByGame' => $this->achievementRepository->countGroupedByGameIds($gameIds),
            'unlockedByGame' => $this->userAchievementRepository->countUnlockedGroupedByGameForUser($user, $gameIds),
        ];
    }
}
