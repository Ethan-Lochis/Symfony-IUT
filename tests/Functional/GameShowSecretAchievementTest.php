<?php

namespace App\Tests\Functional;

final class GameShowSecretAchievementTest extends DatabaseTestCase
{
    public function testSecretAchievementDescriptionIsMaskedWhenNotUnlocked(): void
    {
        $user = $this->createUser();
        $game = $this->createGame();
        $this->createAchievement($game, 'Public Trophy', 'Visible public description.', false);
        $this->createAchievement($game, 'Hidden Trophy', 'Top secret boss spoiler.', true);

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/game/' . $game->getId());

        self::assertResponseIsSuccessful();
        $content = $crawler->text();
        self::assertStringContainsString('Visible public description.', $content);
        self::assertStringNotContainsString('Top secret boss spoiler.', $content);
        self::assertStringContainsString('Succès secret masqué.', $content);
    }

    public function testSecretAchievementDescriptionIsRevealedWhenUnlocked(): void
    {
        $user = $this->createUser();
        $game = $this->createGame();
        $secret = $this->createAchievement($game, 'Hidden Trophy', 'Top secret boss spoiler.', true);
        $this->addGameToLibrary($user, $game);
        $this->unlockAchievement($user, $secret);

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/game/' . $game->getId());

        self::assertResponseIsSuccessful();
        $content = $crawler->text();
        self::assertStringContainsString('Top secret boss spoiler.', $content);
        self::assertStringNotContainsString('Succès secret masqué.', $content);
    }
}
