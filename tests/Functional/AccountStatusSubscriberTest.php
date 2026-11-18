<?php

namespace App\Tests\Functional;

use App\Security\UserChecker;

final class AccountStatusSubscriberTest extends DatabaseTestCase
{
    public function testActiveUserIsNotLoggedOut(): void
    {
        $user = $this->createUser();
        $this->client->loginUser($user);

        $this->client->request('GET', '/games');

        self::assertResponseIsSuccessful();
    }

    public function testDeletedUserIsLoggedOutAndRedirectedHome(): void
    {
        $user = $this->createUser();
        $this->client->loginUser($user);

        $user->setDeletedAt(new \DateTimeImmutable());
        $this->em->flush();

        $this->client->request('GET', '/games');

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
    }

    public function testInactivatedUserIsLoggedOutAndRedirectedToLoginWithFlash(): void
    {
        $user = $this->createUser();
        $this->client->loginUser($user);

        $user->setInactivatedAt(new \DateTimeImmutable());
        $this->em->flush();

        $this->client->request('GET', '/games');

        self::assertResponseRedirects('/login');
        $crawler = $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertStringContainsString(UserChecker::INACTIVATED_MESSAGE, $crawler->text());
    }
}
