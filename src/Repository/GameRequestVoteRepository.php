<?php

namespace App\Repository;

use App\Entity\GameRequest;
use App\Entity\GameRequestVote;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<GameRequestVote>
 */
class GameRequestVoteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GameRequestVote::class);
    }

    public function findOneByRequestAndUser(GameRequest $gameRequest, User $user): ?GameRequestVote
    {
        return $this->findOneBy([
            'gameRequest' => $gameRequest,
            'user' => $user,
        ]);
    }

    public function countByGameRequest(GameRequest $gameRequest): int
    {
        return (int) $this->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->andWhere('v.gameRequest = :gameRequest')
            ->setParameter('gameRequest', $gameRequest)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
