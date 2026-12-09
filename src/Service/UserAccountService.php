<?php

namespace App\Service;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class UserAccountService
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function register(User $user, string $plainPassword): void
    {
        $now = new \DateTimeImmutable();

        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
        $user->setCreatedAt($now);
        $user->setCguAgreedAt($now);

        $this->em->persist($user);
        $this->em->flush();
    }

    public function updateProfile(User $user): void
    {
        $this->em->flush();
    }

    public function changePassword(User $user, string $newPlainPassword): void
    {
        $user->setPassword($this->passwordHasher->hashPassword($user, $newPlainPassword));
        $this->em->flush();
    }
}
