<?php

namespace App\Repository;

use App\Entity\GameRequest;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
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
     * @return GameRequest[]
     */
    public function findWallRequests(?string $status = null, string $sortBy = 'popular'): array
    {
        $qb = $this->createQueryBuilder('gr')
            ->leftJoin('gr.requestedBy', 'u')
            ->addSelect('u')
            ->leftJoin('gr.upvoters', 'up')
            ->addSelect('up');

        if ($status && in_array($status, [GameRequest::STATUS_PENDING, GameRequest::STATUS_APPROVED, GameRequest::STATUS_REJECTED], true)) {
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

        return $qb->getQuery()->getResult();
    }

    /**
     * Compte le nombre de demandes en attente pour un utilisateur donné
     */
    public function countPendingByUser(\App\Entity\User $user): int
    {
        return (int) $this->createQueryBuilder('gr')
            ->select('COUNT(gr.id)')
            ->andWhere('gr.requestedBy = :user')
            ->andWhere('gr.status = :status')
            ->setParameter('user', $user)
            ->setParameter('status', GameRequest::STATUS_PENDING)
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
            ->setParameter('status', GameRequest::STATUS_PENDING)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
