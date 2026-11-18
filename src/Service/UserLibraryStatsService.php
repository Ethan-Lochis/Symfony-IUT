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
        $data = $this->buildUserProgressData($user);

        return [
            'userGames' => $data['userGames'],
            'gameStats' => $data['gameStats'],
            'statusCounts' => $data['statusCounts'],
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
        $data = $this->buildUserProgressData($user);

        return [
            'totalGames' => $data['totalGames'],
            'totalAchievementsUnlocked' => $data['totalAchievementsUnlocked'],
            'totalAchievementsPossible' => $data['totalAchievementsPossible'],
            'completed100PercentGames' => $data['completed100PercentGames'],
            'globalCompletionPercent' => $data['globalCompletionPercent'],
        ];
    }

    /**
     * @return array{
     *     userGames: UserGame[],
     *     gameStats: array<int, array{total: int, unlocked: int, percent: int}>,
     *     statusCounts: array{all: int, backlog: int, in_progress: int, completed: int, abandoned: int},
     *     totalGames: int,
     *     totalAchievementsUnlocked: int,
     *     totalAchievementsPossible: int,
     *     completed100PercentGames: int,
     *     globalCompletionPercent: int,
     * }
     */
    private function buildUserProgressData(User $user): array
    {
        $userGames = $this->userGameRepository->findByUserWithGame($user);

        $gameIds = [];
        foreach ($userGames as $ug) {
            $gameId = $ug->getGame()?->getId();
            if ($gameId !== null) {
                $gameIds[] = $gameId;
            }
        }

        $totalByGame = $this->achievementRepository->countGroupedByGameIds($gameIds);
        $unlockedByGame = $this->userAchievementRepository->countUnlockedGroupedByGameForUser($user, $gameIds);

        $statusCounts = [
            'all' => count($userGames),
            UserGameStatus::BACKLOG->value => 0,
            UserGameStatus::IN_PROGRESS->value => 0,
            UserGameStatus::COMPLETED->value => 0,
            UserGameStatus::ABANDONED->value => 0,
        ];

        $gameStats = [];
        $totalAchievementsPossible = 0;
        $completed100PercentGames = 0;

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
            'userGames' => $userGames,
            'gameStats' => $gameStats,
            'statusCounts' => $statusCounts,
            'totalGames' => count($userGames),
            'totalAchievementsUnlocked' => $totalAchievementsUnlocked,
            'totalAchievementsPossible' => $totalAchievementsPossible,
            'completed100PercentGames' => $completed100PercentGames,
            'globalCompletionPercent' => $globalCompletionPercent,
        ];
    }
}
