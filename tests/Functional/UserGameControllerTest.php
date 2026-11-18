<?php

namespace App\Tests\Functional;

use App\Entity\UserGame;

final class UserGameControllerTest extends DatabaseTestCase
{
    public function testToggleRejectsInvalidCsrfForHtmlAndJson(): void
    {
        $user = $this->createUser();
        $game = $this->createGame();
        $this->client->loginUser($user);

        // HTML invalid CSRF
        $this->client->request('POST', '/game/' . $game->getId() . '/toggle', [
            '_token' => 'invalid-token',
        ]);
        self::assertResponseRedirects('/game/' . $game->getId());
        self::assertNull($this->em->getRepository(UserGame::class)->findOneBy(['user' => $user, 'game' => $game]));

        // AJAX invalid CSRF
        $this->client->xmlHttpRequest('POST', '/game/' . $game->getId() . '/toggle', [
            '_token' => 'invalid-token',
        ]);
        self::assertResponseStatusCodeSame(400);
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertFalse($data['success']);
    }

    public function testToggleAddAndRemoveHtml(): void
    {
        $user = $this->createUser();
        $game = $this->createGame();
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/game/' . $game->getId());
        $token = (string) $crawler->filter('form[action="/game/' . $game->getId() . '/toggle"] input[name="_token"]')->attr('value');

        // Add
        $this->client->request('POST', '/game/' . $game->getId() . '/toggle', ['_token' => $token]);
        self::assertResponseRedirects('/game/' . $game->getId());

        $userGame = $this->em->getRepository(UserGame::class)->findOneBy(['user' => $user, 'game' => $game]);
        self::assertNotNull($userGame);

        // Remove
        $this->client->request('GET', '/game/' . $game->getId());
        $this->client->request('POST', '/game/' . $game->getId() . '/toggle', ['_token' => $token]);
        self::assertResponseRedirects('/game/' . $game->getId());

        $this->em->clear();
        self::assertNull($this->em->getRepository(UserGame::class)->findOneBy(['user' => $user, 'game' => $game]));
    }

    public function testToggleAddAndRemoveJson(): void
    {
        $user = $this->createUser();
        $game = $this->createGame();
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/game/' . $game->getId());
        $token = (string) $crawler->filter('form[action="/game/' . $game->getId() . '/toggle"] input[name="_token"]')->attr('value');

        // Add via AJAX
        $this->client->xmlHttpRequest('POST', '/game/' . $game->getId() . '/toggle', ['_token' => $token]);
        self::assertResponseIsSuccessful();
        $addData = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertTrue($addData['success']);
        self::assertTrue($addData['inLibrary']);
        self::assertSame('backlog', $addData['status']);
        self::assertNotEmpty($addData['statusLabel']);

        // Remove via AJAX
        $this->client->xmlHttpRequest('POST', '/game/' . $game->getId() . '/toggle', ['_token' => $token]);
        self::assertResponseIsSuccessful();
        $removeData = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertTrue($removeData['success']);
        self::assertFalse($removeData['inLibrary']);
        self::assertNull($removeData['status']);
        self::assertNull($removeData['statusLabel']);
    }

    public function testToggleSafeRedirectAllowsRelativeAndBlocksExternalReferer(): void
    {
        $user = $this->createUser();
        $game = $this->createGame();
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/game/' . $game->getId());
        $token = (string) $crawler->filter('form[action="/game/' . $game->getId() . '/toggle"] input[name="_token"]')->attr('value');

        // Safe relative referer
        $this->client->request('POST', '/game/' . $game->getId() . '/toggle', ['_token' => $token], [], [
            'HTTP_REFERER' => '/games?page=2',
        ]);
        self::assertResponseRedirects('/games?page=2');

        // Unsafe external referer
        $this->client->request('POST', '/game/' . $game->getId() . '/toggle', ['_token' => $token], [], [
            'HTTP_REFERER' => 'https://evil.example/phish',
        ]);
        self::assertResponseRedirects('/game/' . $game->getId());

        // Unsafe protocol-relative referer
        $this->client->request('POST', '/game/' . $game->getId() . '/toggle', ['_token' => $token], [], [
            'HTTP_REFERER' => '//evil.example/phish',
        ]);
        self::assertResponseRedirects('/game/' . $game->getId());
    }
}
