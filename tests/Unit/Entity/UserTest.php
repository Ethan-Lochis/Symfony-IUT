<?php

namespace App\Tests\Unit\Entity;

use App\Entity\User;
use PHPUnit\Framework\TestCase;

final class UserTest extends TestCase
{
    public function testSoftDeleteSetsDeletedAtAndAnonymizesEmail(): void
    {
        $deletedAt = new \DateTimeImmutable('2026-01-01 12:00:00');
        $user = (new User())->setEmail('player@example.com');

        $user->softDelete($deletedAt);

        self::assertSame($deletedAt, $user->getDeletedAt());
        self::assertNotSame('player@example.com', $user->getEmail());
        self::assertStringEndsWith('@deleted.local', (string) $user->getEmail());
    }

    public function testSoftDeleteDoesNotDoubleAnonymizeEmail(): void
    {
        $user = (new User())->setEmail('player@example.com');
        $user->softDelete();
        $anonymized = $user->getEmail();

        $user->softDelete();

        self::assertSame($anonymized, $user->getEmail());
    }
}
