<?php

namespace App\Repository;

use App\Entity\Achievement;
use App\Entity\Game;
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
        /** @var UserAchievement[] $results */
        $results = $this->createQueryBuilder('ua')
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

        return $results;
    }

    /**
     * @param int[]|null $gameIds
     * @return array<int, int>
     */
    public function countUnlockedGroupedByGameForUser(User $user, ?array $gameIds = null): array
    {
        if ($gameIds === []) {
            return [];
        }

        $qb = $this->createQueryBuilder('ua')
            ->select('IDENTITY(a.game) AS gameId, COUNT(DISTINCT a.id) AS unlocked')
            ->innerJoin('ua.achievement', 'a')
            ->where('ua.user = :user')
            ->setParameter('user', $user)
            ->groupBy('a.game');

        if ($gameIds !== null) {
            $qb->andWhere('a.game IN (:gameIds)')
                ->setParameter('gameIds', $gameIds);
        }

        /** @var list<array{gameId: int|numeric-string, unlocked: int|numeric-string}> $rows */
        $rows = $qb->getQuery()->getArrayResult();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['gameId']] = (int) $row['unlocked'];
        }

        return $counts;
    }

    /**
     * @return int[]
     */
    public function findUnlockedAchievementIdsForGame(User $user, Game $game): array
    {
        /** @var list<int|numeric-string> $ids */
        $ids = $this->createQueryBuilder('ua')
            ->select('IDENTITY(ua.achievement)')
            ->innerJoin('ua.achievement', 'a')
            ->where('ua.user = :user')
            ->andWhere('a.game = :game')
            ->setParameter('user', $user)
            ->setParameter('game', $game)
            ->getQuery()
            ->getSingleColumnResult();

        return array_map(static fn (int|string $id): int => (int) $id, $ids);
    }

    public function deleteForUserAndGame(User $user, Game $game): void
    {
        $achievementIdsSubquery = $this->getEntityManager()->createQueryBuilder()
            ->select('a.id')
            ->from(Achievement::class, 'a')
            ->where('a.game = :game')
            ->getDQL();

        $this->createQueryBuilder('ua')
            ->delete()
            ->where('ua.user = :user')
            ->andWhere('ua.achievement IN (' . $achievementIdsSubquery . ')')
            ->setParameter('user', $user)
            ->setParameter('game', $game)
            ->getQuery()
            ->execute();
    }
}
