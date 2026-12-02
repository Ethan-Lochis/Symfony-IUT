<?php

namespace App\Tests\Unit\Service;

use App\Dto\GameAchievementStats;
use App\Dto\LibraryOverview;
use App\Dto\ProfileStats;
use App\Entity\Game;
use App\Entity\User;
use App\Entity\UserGame;
use App\Enum\UserGameStatus;
use App\Repository\AchievementRepository;
use App\Repository\UserAchievementRepository;
use App\Repository\UserGameRepository;
use App\Service\UserLibraryStatsService;
use PHPUnit\Framework\TestCase;

final class UserLibraryStatsServiceTest extends TestCase
{
    public function testGetLibraryOverviewComputesStatsAndHandlesZeroAchievements(): void
    {
        $user = new User();

        $game1 = $this->createGameWithId(10);
        $game2 = $this->createGameWithId(20);
        $game3 = $this->createGameWithId(30); // 0 achievements edge case

        $ug1 = (new UserGame())->setUser($user)->setGame($game1)->setStatus(UserGameStatus::IN_PROGRESS);
        $ug2 = (new UserGame())->setUser($user)->setGame($game2)->setStatus(UserGameStatus::COMPLETED);
        $ug3 = (new UserGame())->setUser($user)->setGame($game3)->setStatus(UserGameStatus::BACKLOG);

        $userGameRepo = $this->createStub(UserGameRepository::class);
        $userGameRepo->method('findByUserWithGame')->willReturn([$ug1, $ug2, $ug3]);

        $achievementRepo = $this->createStub(AchievementRepository::class);
        $achievementRepo->method('countGroupedByGameIds')->willReturn([
            10 => 4,
            20 => 3,
            // 30 intentionally absent (0 achievements)
        ]);

        $userAchievementRepo = $this->createStub(UserAchievementRepository::class);
        $userAchievementRepo->method('countUnlockedGroupedByGameForUser')->willReturn([
            10 => 1, // 25%
            20 => 3, // 100%
        ]);

        $service = new UserLibraryStatsService($userGameRepo, $achievementRepo, $userAchievementRepo);
        $overview = $service->getLibraryOverview($user);

        self::assertInstanceOf(LibraryOverview::class, $overview);
        self::assertCount(3, $overview->userGames);
        self::assertSame([
            'all' => 3,
            'backlog' => 1,
            'in_progress' => 1,
            'completed' => 1,
            'abandoned' => 0,
        ], $overview->statusCounts);

        self::assertEquals([
            10 => new GameAchievementStats(total: 4, unlocked: 1, percent: 25),
            20 => new GameAchievementStats(total: 3, unlocked: 3, percent: 100),
            30 => new GameAchievementStats(total: 0, unlocked: 0, percent: 0),
        ], $overview->gameStats);
    }

    public function testGetProfileStatsComputesKpisAndExcludesZeroAchievementGamesFrom100Percent(): void
    {
        $user = new User();

        $game1 = $this->createGameWithId(1);
        $game2 = $this->createGameWithId(2);
        $game3 = $this->createGameWithId(3); // 0 achievements

        $ug1 = (new UserGame())->setUser($user)->setGame($game1);
        $ug2 = (new UserGame())->setUser($user)->setGame($game2);
        $ug3 = (new UserGame())->setUser($user)->setGame($game3);

        $userGameRepo = $this->createStub(UserGameRepository::class);
        $userGameRepo->method('findByUserWithGame')->willReturn([$ug1, $ug2, $ug3]);

        $achievementRepo = $this->createStub(AchievementRepository::class);
        $achievementRepo->method('countGroupedByGameIds')->willReturn([
            1 => 2,
            2 => 4,
            3 => 0,
        ]);

        $userAchievementRepo = $this->createStub(UserAchievementRepository::class);
        $userAchievementRepo->method('countUnlockedGroupedByGameForUser')->willReturn([
            1 => 2, // 100%
            2 => 1, // 25%
        ]);

        $service = new UserLibraryStatsService($userGameRepo, $achievementRepo, $userAchievementRepo);
        $stats = $service->getProfileStats($user);

        self::assertEquals(new ProfileStats(
            totalGames: 3,
            totalAchievementsUnlocked: 3,
            totalAchievementsPossible: 6,
            completed100PercentGames: 1,
            globalCompletionPercent: 50,
        ), $stats);
    }

    public function testGetProfileStatsWithEmptyLibraryReturnsZeros(): void
    {
        $user = new User();

        $userGameRepo = $this->createStub(UserGameRepository::class);
        $userGameRepo->method('findByUserWithGame')->willReturn([]);

        $achievementRepo = $this->createStub(AchievementRepository::class);
        $achievementRepo->method('countGroupedByGameIds')->willReturn([]);

        $userAchievementRepo = $this->createStub(UserAchievementRepository::class);
        $userAchievementRepo->method('countUnlockedGroupedByGameForUser')->willReturn([]);

        $service = new UserLibraryStatsService($userGameRepo, $achievementRepo, $userAchievementRepo);
        $stats = $service->getProfileStats($user);

        self::assertEquals(new ProfileStats(
            totalGames: 0,
            totalAchievementsUnlocked: 0,
            totalAchievementsPossible: 0,
            completed100PercentGames: 0,
            globalCompletionPercent: 0,
        ), $stats);
    }

    private function createGameWithId(int $id): Game
    {
        $game = new Game();
        $ref = new \ReflectionProperty(Game::class, 'id');
        $ref->setValue($game, $id);

        return $game;
    }
}
