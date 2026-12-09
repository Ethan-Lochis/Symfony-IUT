<?php

namespace App\Tests\Unit\Service;

use App\Dto\ToggleGameResult;
use App\Entity\Achievement;
use App\Entity\Game;
use App\Entity\User;
use App\Entity\UserAchievement;
use App\Entity\UserGame;
use App\Enum\UserGameStatus;
use App\Repository\UserAchievementRepository;
use App\Repository\UserGameRepository;
use App\Service\UserLibraryService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

final class UserLibraryServiceTest extends TestCase
{
    public function testToggleGameAddsToLibraryWhenAbsent(): void
    {
        $user = new User();
        $game = new Game();

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::once())
            ->method('persist')
            ->with(self::callback(static fn (mixed $entity): bool => $entity instanceof UserGame
                && $entity->getUser() === $user
                && $entity->getGame() === $game));
        $em->expects(self::once())->method('flush');

        $userGameRepo = $this->createMock(UserGameRepository::class);
        $userGameRepo->expects(self::once())
            ->method('findOneBy')
            ->with(['user' => $user, 'game' => $game])
            ->willReturn(null);

        $userAchievementRepo = $this->createMock(UserAchievementRepository::class);
        $userAchievementRepo->expects(self::never())->method('deleteForUserAndGame');
        $service = new UserLibraryService($em, $userGameRepo, $userAchievementRepo);

        $result = $service->toggleGame($user, $game);

        self::assertEquals(new ToggleGameResult(
            inLibrary: true,
            status: UserGameStatus::BACKLOG,
        ), $result);
    }

    public function testToggleGameRemovesFromLibraryWhenPresent(): void
    {
        $user = new User();
        $game = new Game();
        $existing = (new UserGame())->setUser($user)->setGame($game);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::once())
            ->method('wrapInTransaction')
            ->willReturnCallback(static fn (callable $callback): mixed => $callback($em));
        $em->expects(self::once())->method('remove')->with($existing);

        $userGameRepo = $this->createMock(UserGameRepository::class);
        $userGameRepo->expects(self::once())
            ->method('findOneBy')
            ->with(['user' => $user, 'game' => $game])
            ->willReturn($existing);

        $userAchievementRepo = $this->createMock(UserAchievementRepository::class);
        $userAchievementRepo->expects(self::once())
            ->method('deleteForUserAndGame')
            ->with($user, $game);
        $service = new UserLibraryService($em, $userGameRepo, $userAchievementRepo);

        $result = $service->toggleGame($user, $game);

        self::assertEquals(new ToggleGameResult(
            inLibrary: false,
            status: null,
        ), $result);
    }

    public function testUpdateStatusThrowsDomainExceptionWhenGameNotInLibrary(): void
    {
        $user = new User();
        $game = new Game();

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::never())->method('flush');

        $userGameRepo = $this->createStub(UserGameRepository::class);
        $userGameRepo->method('findOneBy')->willReturn(null);

        $userAchievementRepo = $this->createStub(UserAchievementRepository::class);
        $service = new UserLibraryService($em, $userGameRepo, $userAchievementRepo);

        $this->expectException(\DomainException::class);
        $service->updateStatus($user, $game, UserGameStatus::COMPLETED);
    }

    public function testUpdateStatusUpdatesAndFlushesWhenInLibrary(): void
    {
        $user = new User();
        $game = new Game();
        $userGame = (new UserGame())->setUser($user)->setGame($game)->setStatus(UserGameStatus::BACKLOG);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::once())->method('flush');

        $userGameRepo = $this->createStub(UserGameRepository::class);
        $userGameRepo->method('findOneBy')->willReturn($userGame);

        $userAchievementRepo = $this->createStub(UserAchievementRepository::class);
        $service = new UserLibraryService($em, $userGameRepo, $userAchievementRepo);

        $service->updateStatus($user, $game, UserGameStatus::COMPLETED);

        self::assertSame(UserGameStatus::COMPLETED, $userGame->getStatus());
    }

    public function testToggleAchievementThrowsDomainExceptionWhenGameNotInLibrary(): void
    {
        $user = new User();
        $game = new Game();
        $achievement = (new Achievement())->setGame($game);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::never())->method('persist');
        $em->expects(self::never())->method('remove');
        $em->expects(self::never())->method('flush');

        $userGameRepo = $this->createStub(UserGameRepository::class);
        $userGameRepo->method('findOneBy')->willReturn(null);

        $userAchievementRepo = $this->createStub(UserAchievementRepository::class);
        $service = new UserLibraryService($em, $userGameRepo, $userAchievementRepo);

        $this->expectException(\DomainException::class);
        $service->toggleAchievement($user, $achievement);
    }

    public function testToggleAchievementUnlocksWhenAbsentAndLocksWhenPresent(): void
    {
        $user = new User();
        $game = new Game();
        $achievement = (new Achievement())->setGame($game);
        $userGame = (new UserGame())->setUser($user)->setGame($game);

        // Unlock branch
        $emUnlock = $this->createMock(EntityManagerInterface::class);
        $emUnlock->expects(self::once())
            ->method('persist')
            ->with(self::callback(static fn (mixed $entity): bool => $entity instanceof UserAchievement
                && $entity->getUser() === $user
                && $entity->getAchievement() === $achievement));
        $emUnlock->expects(self::once())->method('flush');

        $userGameRepo = $this->createStub(UserGameRepository::class);
        $userGameRepo->method('findOneBy')->willReturn($userGame);

        $userAchievementRepoUnlock = $this->createStub(UserAchievementRepository::class);
        $userAchievementRepoUnlock->method('findOneBy')->willReturn(null);

        $unlockService = new UserLibraryService($emUnlock, $userGameRepo, $userAchievementRepoUnlock);
        self::assertTrue($unlockService->toggleAchievement($user, $achievement));

        // Lock again branch
        $existing = (new UserAchievement())->setUser($user)->setAchievement($achievement);
        $emLock = $this->createMock(EntityManagerInterface::class);
        $emLock->expects(self::once())->method('remove')->with($existing);
        $emLock->expects(self::once())->method('flush');

        $userAchievementRepoLock = $this->createStub(UserAchievementRepository::class);
        $userAchievementRepoLock->method('findOneBy')->willReturn($existing);

        $lockService = new UserLibraryService($emLock, $userGameRepo, $userAchievementRepoLock);
        self::assertFalse($lockService->toggleAchievement($user, $achievement));
    }
}
