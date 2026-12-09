<?php

namespace App\Tests\Functional\Admin;

use App\Entity\GameRequest;
use App\Enum\GameRequestStatus;
use App\Tests\Functional\DatabaseTestCase;

final class GameRequestCrudControllerTest extends DatabaseTestCase
{
    public function testApproveRequestRedirectsToPrefilledGameCreationForm(): void
    {
        $admin = $this->createUser('admin@example.com', 'adminuser', ['ROLE_ADMIN']);
        $requester = $this->createUser('player@example.com', 'player');
        $gameRequest = $this->createGameRequest($requester, 'Silksong');
        $gameRequest->setDescription('Suite très attendue de Hollow Knight.');
        $this->em->flush();

        $this->client->loginUser($admin);

        $crawler = $this->client->request('GET', '/admin/game-request');
        self::assertResponseIsSuccessful();

        $approveForm = $crawler->filter('form[action*="approve-request"]')->first()->form();
        $this->client->submit($approveForm);

        self::assertResponseRedirects();
        $location = (string) $this->client->getResponse()->headers->get('Location');
        self::assertStringContainsString('/admin/game/new', $location);
        self::assertStringContainsString('gameRequestId=' . $gameRequest->getId(), $location);

        $this->em->clear();
        $updatedRequest = $this->em->find(GameRequest::class, $gameRequest->getId());
        self::assertNotNull($updatedRequest);
        // La demande reste en attente tant que le jeu n'est pas enregistré
        self::assertSame(GameRequestStatus::PENDING, $updatedRequest->getStatus());

        $newGameCrawler = $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSame('Silksong', $newGameCrawler->filter('input[name="Game[title]"]')->attr('value'));
        self::assertSame(
            'Suite très attendue de Hollow Knight.',
            trim($newGameCrawler->filter('textarea[name="Game[description]"]')->text())
        );

        $gameForm = $newGameCrawler->filter('form[name="Game"]')->form([
            'Game[coverUrl]' => 'https://example.com/silksong.jpg',
            'Game[releasedDate]' => '2026-09-04',
        ]);
        $this->client->submit($gameForm);
        self::assertResponseRedirects();

        $this->em->clear();
        $approvedRequest = $this->em->find(GameRequest::class, $gameRequest->getId());
        self::assertNotNull($approvedRequest);
        self::assertSame(GameRequestStatus::APPROVED, $approvedRequest->getStatus());
    }

    public function testRejectRequestRedirectsBackToIndex(): void
    {
        $admin = $this->createUser('admin@example.com', 'adminuser', ['ROLE_ADMIN']);
        $requester = $this->createUser('player@example.com', 'player');
        $gameRequest = $this->createGameRequest($requester, 'Jeu Doublon');

        $this->client->loginUser($admin);

        $crawler = $this->client->request('GET', '/admin/game-request');
        self::assertResponseIsSuccessful();

        $rejectForm = $crawler->filter('form[action*="reject-request"]')->first()->form();
        $this->client->submit($rejectForm);

        self::assertResponseRedirects();
        $location = (string) $this->client->getResponse()->headers->get('Location');
        self::assertStringContainsString('/admin/game-request', $location);

        $this->em->clear();
        $updatedRequest = $this->em->find(GameRequest::class, $gameRequest->getId());
        self::assertNotNull($updatedRequest);
        self::assertSame(GameRequestStatus::REJECTED, $updatedRequest->getStatus());
    }
}
