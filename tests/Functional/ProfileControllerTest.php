<?php

namespace App\Tests\Functional;

use App\Entity\User;

final class ProfileControllerTest extends DatabaseTestCase
{
    public function testProfileRequiresAuthentication(): void
    {
        $this->client->request('GET', '/profile');
        self::assertResponseRedirects('/login');
    }

    public function testUserCanUpdateUsername(): void
    {
        $user = $this->createUser('player@example.com', 'OldPseudo');
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/profile');
        self::assertResponseIsSuccessful();

        $form = $crawler->filter('form[name="profile_edit"]')->form([
            'profile_edit[username]' => 'NewPseudo',
        ]);
        $this->client->submit($form);

        self::assertResponseRedirects('/profile');
        $this->em->clear();
        $reloaded = $this->em->find(User::class, $user->getId());
        self::assertNotNull($reloaded);
        self::assertSame('NewPseudo', $reloaded->getUsername());
    }

    public function testInvalidUsernameDoesNotMutateNavbarOrPersist(): void
    {
        $user = $this->createUser('player@example.com', 'ValidPseudo');
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/profile');
        $form = $crawler->filter('form[name="profile_edit"]')->form([
            'profile_edit[username]' => 'ab',
        ]);
        $invalidCrawler = $this->client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('ValidPseudo', $invalidCrawler->filter('.user-identifier')->text());

        $this->em->clear();
        $reloaded = $this->em->find(User::class, $user->getId());
        self::assertNotNull($reloaded);
        self::assertSame('ValidPseudo', $reloaded->getUsername());
    }
}
