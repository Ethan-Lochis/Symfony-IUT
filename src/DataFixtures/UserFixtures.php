<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserFixtures extends Fixture
{
    public const string REF_ADMIN = 'user-admin';
    public const string REF_PLAYER_1 = 'user-player-1';
    public const string REF_PLAYER_2 = 'user-player-2';
    public const string REF_PLAYER_EMPTY = 'user-player-empty';
    public const string REF_INACTIVE = 'user-inactive';
    public const string REF_DELETED = 'user-deleted';

    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $now = new \DateTimeImmutable();

        $users = [
            [
                'ref' => self::REF_ADMIN,
                'email' => 'admin@trophytracker.test',
                'username' => 'AdminTracker',
                'roles' => ['ROLE_ADMIN'],
                'password' => 'Admin123!',
                'created_at' => $now->modify('-60 days'),
            ],
            [
                'ref' => self::REF_PLAYER_1,
                'email' => 'player1@trophytracker.test',
                'username' => 'Completionist',
                'roles' => ['ROLE_USER'],
                'password' => 'Password123!',
                'created_at' => $now->modify('-45 days'),
            ],
            [
                'ref' => self::REF_PLAYER_2,
                'email' => 'player2@trophytracker.test',
                'username' => 'CasualGamer',
                'roles' => ['ROLE_USER'],
                'password' => 'Password123!',
                'created_at' => $now->modify('-20 days'),
            ],
            [
                'ref' => self::REF_PLAYER_EMPTY,
                'email' => 'player3@trophytracker.test',
                'username' => 'EmptyShelf',
                'roles' => ['ROLE_USER'],
                'password' => 'Password123!',
                'created_at' => $now->modify('-5 days'),
            ],
            [
                'ref' => self::REF_INACTIVE,
                'email' => 'inactive@trophytracker.test',
                'username' => 'InactiveUser',
                'roles' => ['ROLE_USER'],
                'password' => 'Password123!',
                'created_at' => $now->modify('-30 days'),
                'inactivated_at' => $now->modify('-2 days'),
            ],
            [
                'ref' => self::REF_DELETED,
                'email' => 'deleted@trophytracker.test',
                'username' => 'DeletedUser',
                'roles' => ['ROLE_USER'],
                'password' => 'Password123!',
                'created_at' => $now->modify('-90 days'),
                'soft_delete' => true,
            ],
        ];

        foreach ($users as $data) {
            $user = (new User())
                ->setEmail($data['email'])
                ->setUsername($data['username'])
                ->setRoles($data['roles'])
                ->setCreatedAt($data['created_at'])
                ->setCguAgreedAt($data['created_at']);

            $user->setPassword($this->passwordHasher->hashPassword($user, $data['password']));

            if (isset($data['inactivated_at'])) {
                $user->setInactivatedAt($data['inactivated_at']);
            }

            if (!empty($data['soft_delete'])) {
                $user->softDelete($now->modify('-1 day'));
            }

            $manager->persist($user);
            $this->addReference($data['ref'], $user);
        }

        $manager->flush();
    }
}
