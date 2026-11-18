<?php

namespace App\Tests\Unit\Security;

use App\Entity\User;
use App\Security\UserChecker;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;

final class UserCheckerTest extends TestCase
{
    private UserChecker $checker;

    protected function setUp(): void
    {
        $this->checker = new UserChecker();
    }

    public function testCheckPreAuthAllowsActiveUser(): void
    {
        $user = new User();

        $this->checker->checkPreAuth($user);
        $this->addToAssertionCount(1);
    }

    public function testCheckPreAuthThrowsForDeletedUser(): void
    {
        $user = (new User())->setDeletedAt(new \DateTimeImmutable());

        $this->expectException(UserNotFoundException::class);
        $this->checker->checkPreAuth($user);
    }

    public function testCheckPreAuthIgnoresNonAppUser(): void
    {
        $otherUser = $this->createStub(UserInterface::class);

        $this->checker->checkPreAuth($otherUser);
        $this->addToAssertionCount(1);
    }

    public function testCheckPostAuthAllowsActiveUser(): void
    {
        $user = new User();

        $this->checker->checkPostAuth($user);
        $this->addToAssertionCount(1);
    }

    public function testCheckPostAuthThrowsForInactivatedUser(): void
    {
        $user = (new User())->setInactivatedAt(new \DateTimeImmutable());

        $this->expectException(CustomUserMessageAccountStatusException::class);
        $this->expectExceptionMessage(UserChecker::INACTIVATED_MESSAGE);
        $this->checker->checkPostAuth($user);
    }
}
