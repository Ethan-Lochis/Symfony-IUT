<?php

namespace App\Tests\Functional;

use App\Entity\Achievement;
use App\Entity\Game;
use App\Entity\GameRequest;
use App\Entity\GameRequestVote;
use App\Entity\User;
use App\Entity\UserAchievement;
use App\Entity\UserGame;
use App\Enum\GameRequestStatus;
use App\Enum\UserGameStatus;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class DatabaseTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = static::createClient();
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $this->em = $em;

        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($this->em);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    /**
     * @param list<string> $roles
     */
    protected function createUser(
        string $email = 'user@example.com',
        string $username = 'testuser',
        array $roles = ['ROLE_USER'],
    ): User {
        $now = new \DateTimeImmutable();
        $user = (new User())
            ->setEmail($email)
            ->setUsername($username)
            ->setRoles($roles)
            ->setPassword('$2y$13$hashedpasswordplaceholder00000000000000000000000000000')
            ->setCreatedAt($now)
            ->setCguAgreedAt($now);

        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    protected function createGame(string $title = 'Hollow Knight'): Game
    {
        $game = (new Game())
            ->setTitle($title)
            ->setDescription('An epic action-adventure game.')
            ->setCoverUrl('https://example.com/cover.jpg')
            ->setReleasedDate(new \DateTimeImmutable('2017-02-24'))
            ->setIsDlc(false)
            ->setCreatedAt(new \DateTimeImmutable());

        $this->em->persist($game);
        $this->em->flush();

        return $game;
    }

    protected function createAchievement(
        Game $game,
        string $title = 'First Steps',
        string $description = 'Complete the tutorial.',
        bool $isSecret = false,
    ): Achievement {
        $achievement = (new Achievement())
            ->setGame($game)
            ->setTitle($title)
            ->setDescription($description)
            ->setIsSecret($isSecret)
            ->setCreatedAt(new \DateTimeImmutable());

        $game->addAchievement($achievement);
        $this->em->persist($achievement);
        $this->em->flush();

        return $achievement;
    }

    protected function addGameToLibrary(User $user, Game $game, UserGameStatus $status = UserGameStatus::BACKLOG): UserGame
    {
        $userGame = (new UserGame())
            ->setUser($user)
            ->setGame($game)
            ->setStatus($status);

        $this->em->persist($userGame);
        $this->em->flush();

        return $userGame;
    }

    protected function unlockAchievement(User $user, Achievement $achievement): UserAchievement
    {
        $ua = (new UserAchievement())
            ->setUser($user)
            ->setAchievement($achievement)
            ->setUnlockedAt(new \DateTimeImmutable());

        $this->em->persist($ua);
        $this->em->flush();

        return $ua;
    }

    protected function createGameRequest(
        User $user,
        string $title = 'Silksong',
        GameRequestStatus $status = GameRequestStatus::PENDING,
    ): GameRequest {
        $gr = (new GameRequest())
            ->setTitle($title)
            ->setDescription('Please add this game.')
            ->setRequestedBy($user)
            ->setStatus($status)
            ->setUpvotesCount(1);

        $vote = (new GameRequestVote())
            ->setGameRequest($gr)
            ->setUser($user);

        $this->em->persist($gr);
        $this->em->persist($vote);
        $this->em->flush();

        return $gr;
    }
}
