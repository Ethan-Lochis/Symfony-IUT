<?php

namespace App\Tests\Functional;

use App\Entity\UserAchievement;

final class AchievementControllerTest extends DatabaseTestCase
{
    public function testUnlockRejectsInvalidCsrf(): void
    {
        $user = $this->createUser();
        $game = $this->createGame();
        $achievement = $this->createAchievement($game);
        $this->addGameToLibrary($user, $game);
        $this->client->loginUser($user);

        $this->client->request('POST', '/achievement/' . $achievement->getId() . '/unlock', [
            '_token' => 'invalid-token',
        ]);

        self::assertResponseRedirects('/game/' . $game->getId());
        self::assertNull(
            $this->em->getRepository(UserAchievement::class)->findOneBy([
                'user' => $user,
                'achievement' => $achievement,
            ])
        );
    }

    public function testUnlockRequiresGameInUserLibrary(): void
    {
        $user = $this->createUser();
        $game = $this->createGame();
        $achievement = $this->createAchievement($game);
        $userGame = $this->addGameToLibrary($user, $game);
        $this->client->loginUser($user);

        // Grab a valid CSRF token while the form is rendered, then remove the game from library
        $crawler = $this->client->request('GET', '/game/' . $game->getId());
        $token = (string) $crawler->filter('form[action="/achievement/' . $achievement->getId() . '/unlock"] input[name="_token"]')->attr('value');

        $managedUserGame = $this->em->find(\App\Entity\UserGame::class, $userGame->getId());
        self::assertNotNull($managedUserGame);
        $this->em->remove($managedUserGame);
        $this->em->flush();

        $this->client->request('POST', '/achievement/' . $achievement->getId() . '/unlock', [
            '_token' => $token,
        ]);

        self::assertResponseRedirects('/game/' . $game->getId());
        $followCrawler = $this->client->followRedirect();
        self::assertStringContainsString('Vous devez ajouter ce jeu à votre bibliothèque', $followCrawler->text());
        self::assertNull(
            $this->em->getRepository(UserAchievement::class)->findOneBy([
                'user' => $user,
                'achievement' => $achievement,
            ])
        );
    }

    public function testUnlockAndLockAchievement(): void
    {
        $user = $this->createUser();
        $game = $this->createGame();
        $achievement = $this->createAchievement($game);
        $this->addGameToLibrary($user, $game);
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/game/' . $game->getId());
        $token = (string) $crawler->filter('form[action="/achievement/' . $achievement->getId() . '/unlock"] input[name="_token"]')->attr('value');

        // Unlock
        $this->client->request('POST', '/achievement/' . $achievement->getId() . '/unlock', [
            '_token' => $token,
        ]);
        self::assertResponseRedirects('/game/' . $game->getId());
        self::assertNotNull(
            $this->em->getRepository(UserAchievement::class)->findOneBy([
                'user' => $user,
                'achievement' => $achievement,
            ])
        );

        // Lock again
        $this->client->request('POST', '/achievement/' . $achievement->getId() . '/unlock', [
            '_token' => $token,
        ]);
        self::assertResponseRedirects('/game/' . $game->getId());
        $this->em->clear();
        self::assertNull(
            $this->em->getRepository(UserAchievement::class)->findOneBy([
                'user' => $user,
                'achievement' => $achievement,
            ])
        );
    }
}
