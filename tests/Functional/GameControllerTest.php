<?php

namespace App\Tests\Functional;

use Symfony\Component\HttpFoundation\Response;

final class GameControllerTest extends DatabaseTestCase
{
    public function testCatalogIndexListsGamesAndSupportsSearch(): void
    {
        $this->createGame('Hollow Knight');
        $this->createGame('Hades');

        $crawler = $this->client->request('GET', '/games');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Hollow Knight', $crawler->text());
        self::assertStringContainsString('Hades', $crawler->text());

        $searchCrawler = $this->client->request('GET', '/games?q=Hades');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Hades', $searchCrawler->text());
        self::assertStringNotContainsString('Hollow Knight', $searchCrawler->text());
    }

    public function testGameShowReturnsNotFoundForUnknownId(): void
    {
        $this->client->request('GET', '/game/999999');
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }
}
