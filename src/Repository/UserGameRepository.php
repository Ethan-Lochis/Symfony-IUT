<?php

namespace App\Repository;

use App\Entity\User;
use App\Entity\UserGame;
use App\Enum\UserGameStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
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

    /**
     * @return Paginator<UserGame>
     */
    public function findPaginatedByUserWithGame(
        User $user,
        ?UserGameStatus $status = null,
        int $page = 1,
        int $limit = 12,
    ): Paginator {
        $page = max(1, $page);
        $limit = max(1, $limit);

        $qb = $this->createQueryBuilder('ug')
            ->innerJoin('ug.game', 'g')
            ->addSelect('g')
            ->where('ug.user = :user')
            ->setParameter('user', $user)
            ->orderBy('ug.addedAt', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        if ($status !== null) {
            $qb->andWhere('ug.status = :status')
                ->setParameter('status', $status);
        }

        return new Paginator($qb->getQuery(), fetchJoinCollection: false);
    }

    /**
     * @return array<string, int>
     */
    public function countGroupedByStatusForUser(User $user): array
    {
        $counts = ['all' => 0];
        foreach (UserGameStatus::cases() as $case) {
            $counts[$case->value] = 0;
        }

        /** @var list<array{status: UserGameStatus|string, total: int|numeric-string}> $rows */
        $rows = $this->createQueryBuilder('ug')
            ->select('ug.status AS status, COUNT(ug.id) AS total')
            ->where('ug.user = :user')
            ->setParameter('user', $user)
            ->groupBy('ug.status')
            ->getQuery()
            ->getArrayResult();

        foreach ($rows as $row) {
            $statusKey = $row['status'] instanceof UserGameStatus ? $row['status']->value : $row['status'];
            $total = (int) $row['total'];
            $counts[$statusKey] = $total;
            $counts['all'] += $total;
        }

        return $counts;
    }
}
