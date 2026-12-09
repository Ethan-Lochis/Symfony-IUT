<?php

namespace App\Tests\Functional;

final class HomeControllerTest extends DatabaseTestCase
{
    public function testHomeShowsLandingPageForGuest(): void
    {
        $this->createGame('Elden Ring');

        $crawler = $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Elden Ring', $crawler->text());
    }

    public function testHomeShowsUserLibraryWhenAuthenticated(): void
    {
        $user = $this->createUser();
        $game = $this->createGame('Celeste');
        $this->addGameToLibrary($user, $game);

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Ma Bibliothèque', $crawler->text());
        self::assertStringContainsString('Celeste', $crawler->text());
    }
}
