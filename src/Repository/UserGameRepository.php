<?php

namespace App\Repository;

use App\Entity\User;
use App\Entity\UserGame;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UserGame>
 */
class UserGameRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserGame::class);
    }

    /**
     * @return UserGame[]
     */
    public function findByUserWithGame(User $user): array
    {
        /** @var UserGame[] $results */
        $results = $this->createQueryBuilder('ug')
            ->innerJoin('ug.game', 'g')
            ->addSelect('g')
            ->where('ug.user = :user')
            ->setParameter('user', $user)
            ->orderBy('ug.addedAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $results;
    }
}
