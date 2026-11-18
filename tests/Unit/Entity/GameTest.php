<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Game;
use PHPUnit\Framework\TestCase;

final class GameTest extends TestCase
{
    public function testConstructorInitializesCreatedAtAndCollections(): void
    {
        $before = new \DateTimeImmutable();
        $game = new Game();
        $after = new \DateTimeImmutable();

        $createdAt = $game->getCreatedAt();
        self::assertInstanceOf(\DateTimeImmutable::class, $createdAt);
        self::assertGreaterThanOrEqual($before, $createdAt);
        self::assertLessThanOrEqual($after, $createdAt);

        self::assertCount(0, $game->getGames());
        self::assertCount(0, $game->getAchievements());
        self::assertCount(0, $game->getUserGames());
    }

    public function testSettersAcceptNullBeforeValidation(): void
    {
        $game = (new Game())
            ->setTitle(null)
            ->setDescription(null)
            ->setCoverUrl(null)
            ->setReleasedDate(null);

        self::assertNull($game->getTitle());
        self::assertNull($game->getDescription());
        self::assertNull($game->getCoverUrl());
        self::assertNull($game->getReleasedDate());
    }
}
