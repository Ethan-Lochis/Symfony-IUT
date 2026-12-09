<?php

namespace App\Repository;

use App\Entity\GameRequest;
use App\Entity\GameRequestVote;
use App\Entity\User;
use App\Enum\GameRequestStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<GameRequest>
 */
class GameRequestRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GameRequest::class);
    }

    /**
     * @return Paginator<GameRequest>
     */
    public function findWallRequests(?GameRequestStatus $status = null, string $sortBy = 'popular', int $page = 1, int $limit = 12): Paginator
    {
        $page = max(1, $page);
        $limit = max(1, $limit);

        $qb = $this->createQueryBuilder('gr')
            ->leftJoin('gr.requestedBy', 'u')
            ->addSelect('u');

        if ($status !== null) {
            $qb->andWhere('gr.status = :status')
                ->setParameter('status', $status);
        }

        if ($sortBy === 'recent') {
            $qb->orderBy('gr.createdAt', 'DESC');
        } else {
            // Par défaut : les plus populaires en premier, puis les plus récents
            $qb->orderBy('gr.upvotesCount', 'DESC')
                ->addOrderBy('gr.createdAt', 'DESC');
        }

        $qb->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        return new Paginator($qb->getQuery(), fetchJoinCollection: false);
    }

    /**
     * @param int[] $requestIds
     * @return int[]
     */
    public function findUpvotedRequestIdsByUser(User $user, array $requestIds): array
    {
        if ($requestIds === []) {
            return [];
        }

        /** @var list<int|numeric-string> $ids */
        $ids = $this->getEntityManager()->createQueryBuilder()
            ->select('IDENTITY(v.gameRequest)')
            ->from(GameRequestVote::class, 'v')
            ->andWhere('v.user = :user')
            ->andWhere('v.gameRequest IN (:ids)')
            ->setParameter('user', $user)
            ->setParameter('ids', $requestIds)
            ->getQuery()
            ->getSingleColumnResult();

        return array_map(static fn (int|string $id): int => (int) $id, $ids);
    }

    /**
     * Compte le nombre de demandes en attente pour un utilisateur donné
     */
    public function countPendingByUser(User $user): int
    {
        return (int) $this->createQueryBuilder('gr')
            ->select('COUNT(gr.id)')
            ->andWhere('gr.requestedBy = :user')
            ->andWhere('gr.status = :status')
            ->setParameter('user', $user)
            ->setParameter('status', GameRequestStatus::PENDING)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Compte le nombre total de demandes en attente (pour le badge admin)
     */
    public function countPendingTotal(): int
    {
        return (int) $this->createQueryBuilder('gr')
            ->select('COUNT(gr.id)')
            ->andWhere('gr.status = :status')
            ->setParameter('status', GameRequestStatus::PENDING)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
