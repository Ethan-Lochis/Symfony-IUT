<?php

namespace App\Repository;

use App\Entity\UserAchievement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UserAchievement>
 */
class UserAchievementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserAchievement::class);
    }

    /**
     * @return UserAchievement[]
     */
    public function findLatestForUser(\App\Entity\User $user, int $limit = 6): array
    {
        return $this->createQueryBuilder('ua')
            ->join('ua.achievement', 'a')
            ->addSelect('a')
            ->join('a.game', 'g')
            ->addSelect('g')
            ->where('ua.user = :user')
            ->setParameter('user', $user)
            ->orderBy('ua.unlockedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
