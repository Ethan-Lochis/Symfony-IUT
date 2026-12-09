<?php

namespace App\Repository;

use App\Entity\Achievement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Achievement>
 */
class AchievementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Achievement::class);
    }

    /**
     * @param int[] $gameIds
     * @return array<int, int>
     */
    public function countGroupedByGameIds(array $gameIds): array
    {
        if ($gameIds === []) {
            return [];
        }

        /** @var list<array{gameId: int|numeric-string, total: int|numeric-string}> $rows */
        $rows = $this->createQueryBuilder('a')
            ->select('IDENTITY(a.game) AS gameId, COUNT(a.id) AS total')
            ->where('a.game IN (:gameIds)')
            ->setParameter('gameIds', $gameIds)
            ->groupBy('a.game')
            ->getQuery()
            ->getArrayResult();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['gameId']] = (int) $row['total'];
        }

        return $counts;
    }
}
