<?php

namespace App\Repository;

use App\Entity\GameRequest;
use App\Enum\GameRequestStatus;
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

        $statusEnum = $status ? GameRequestStatus::tryFrom($status) : null;
        if ($statusEnum !== null) {
            $qb->andWhere('gr.status = :status')
                ->setParameter('status', $statusEnum);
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
