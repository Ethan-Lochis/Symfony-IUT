<?php

namespace App\Repository;

use App\Entity\User;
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
    public function findLatestForUser(User $user, int $limit = 6): array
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

    /**
     * @return array<int, int>
     */
    public function countUnlockedGroupedByGameForUser(User $user): array
    {
        $rows = $this->createQueryBuilder('ua')
            ->select('IDENTITY(a.game) AS gameId, COUNT(DISTINCT a.id) AS unlocked')
            ->innerJoin('ua.achievement', 'a')
            ->where('ua.user = :user')
            ->setParameter('user', $user)
            ->groupBy('a.game')
            ->getQuery()
            ->getArrayResult();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['gameId']] = (int) $row['unlocked'];
        }

        return $counts;
    }
}
