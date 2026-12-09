<?php

namespace App\DataFixtures;

use App\Entity\Achievement;
use App\Entity\Game;
use App\Entity\User;
use App\Entity\UserAchievement;
use App\Entity\UserGame;
use App\Enum\UserGameStatus;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class LibraryFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        $now = new \DateTimeImmutable();

        $player1 = $this->getReference(UserFixtures::REF_PLAYER_1, User::class);
        $player2 = $this->getReference(UserFixtures::REF_PLAYER_2, User::class);

        $libraryEntries = [
            // Player 1: covers all 4 statuses + DLC
            [
                'user' => $player1,
                'gameRef' => GameFixtures::REF_HOLLOW_KNIGHT,
                'status' => UserGameStatus::COMPLETED,
                'addedAt' => $now->modify('-40 days'),
                'unlockedAchievements' => [0, 1], // 100% including secrets
            ],
            [
                'user' => $player1,
                'gameRef' => GameFixtures::REF_WITCHER_3,
                'status' => UserGameStatus::IN_PROGRESS,
                'addedAt' => $now->modify('-25 days'),
                'unlockedAchievements' => [0, 1, 2], // 3/5 including 1 secret
            ],
            [
                'user' => $player1,
                'gameRef' => GameFixtures::REF_ELDEN_RING,
                'status' => UserGameStatus::IN_PROGRESS,
                'addedAt' => $now->modify('-15 days'),
                'unlockedAchievements' => [0, 4], // 2/5 regular
            ],
            [
                'user' => $player1,
                'gameRef' => GameFixtures::REF_CYBERPUNK,
                'status' => UserGameStatus::COMPLETED,
                'addedAt' => $now->modify('-35 days'),
                'unlockedAchievements' => [0, 1, 2, 3], // 100%
            ],
            [
                'user' => $player1,
                'gameRef' => GameFixtures::REF_PHANTOM_LIBERTY,
                'status' => UserGameStatus::BACKLOG,
                'addedAt' => $now->modify('-10 days'),
                'unlockedAchievements' => [],
            ],
            [
                'user' => $player1,
                'gameRef' => GameFixtures::REF_PORTAL_2,
                'status' => UserGameStatus::ABANDONED,
                'addedAt' => $now->modify('-30 days'),
                'unlockedAchievements' => [0],
            ],

            // Player 2: partial library
            [
                'user' => $player2,
                'gameRef' => GameFixtures::REF_CELESTE,
                'status' => UserGameStatus::IN_PROGRESS,
                'addedAt' => $now->modify('-12 days'),
                'unlockedAchievements' => [0, 1],
            ],
            [
                'user' => $player2,
                'gameRef' => GameFixtures::REF_HADES,
                'status' => UserGameStatus::BACKLOG,
                'addedAt' => $now->modify('-3 days'),
                'unlockedAchievements' => [],
            ],
        ];

        foreach ($libraryEntries as $entry) {
            $game = $this->getReference($entry['gameRef'], Game::class);

            $userGame = (new UserGame())
                ->setUser($entry['user'])
                ->setGame($game)
                ->setStatus($entry['status'])
                ->setAddedAt($entry['addedAt']);

            $manager->persist($userGame);

            foreach ($entry['unlockedAchievements'] as $achIndex => $index) {
                $achievement = $this->getReference(
                    sprintf('%s-ach-%d', $entry['gameRef'], $index),
                    Achievement::class
                );

                $userAchievement = (new UserAchievement())
                    ->setUser($entry['user'])
                    ->setAchievement($achievement)
                    ->setUnlockedAt($entry['addedAt']->modify(sprintf('+%d hours', $achIndex + 1)));

                $manager->persist($userAchievement);
            }
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            UserFixtures::class,
            GameFixtures::class,
        ];
    }
}
