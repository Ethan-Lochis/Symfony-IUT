<?php

namespace App\Repository;

use App\Entity\GameRequest;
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

        $ids = $this->createQueryBuilder('gr')
            ->select('gr.id')
            ->innerJoin('gr.upvoters', 'up')
            ->andWhere('up = :user')
            ->andWhere('gr.id IN (:ids)')
            ->setParameter('user', $user)
            ->setParameter('ids', $requestIds)
            ->getQuery()
            ->getSingleColumnResult();

        return array_map('intval', $ids);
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

    /**
     * Ajoute ou retire le vote d'un utilisateur sans hydrater la collection $upvoters
     * et resynchronise le compteur upvotesCount.
     *
     * @return array{isUpvoted: bool, upvotesCount: int}
     */
    public function toggleVoteAtomically(int $gameRequestId, int $userId): array
    {
        $conn = $this->getEntityManager()->getConnection();

        $deleted = $conn->executeStatement(
            'DELETE FROM game_request_votes WHERE game_request_id = :requestId AND user_id = :userId',
            [
                'requestId' => $gameRequestId,
                'userId' => $userId,
            ]
        );

        if ($deleted > 0) {
            $isUpvoted = false;
        } else {
            $conn->executeStatement(
                'INSERT INTO game_request_votes (game_request_id, user_id) VALUES (:requestId, :userId)',
                [
                    'requestId' => $gameRequestId,
                    'userId' => $userId,
                ]
            );
            $isUpvoted = true;
        }

        $upvotesCount = (int) $conn->fetchOne(
            'SELECT COUNT(*) FROM game_request_votes WHERE game_request_id = :requestId',
            ['requestId' => $gameRequestId]
        );

        $conn->executeStatement(
            'UPDATE game_request SET upvotes_count = :count WHERE id = :requestId',
            [
                'count' => $upvotesCount,
                'requestId' => $gameRequestId,
            ]
        );

        return [
            'isUpvoted' => $isUpvoted,
            'upvotesCount' => $upvotesCount,
        ];
    }
}
