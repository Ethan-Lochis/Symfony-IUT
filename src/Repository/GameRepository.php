<?php

namespace App\Repository;

use App\Entity\Game;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Game>
 */
class GameRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Game::class);
    }

    /**
     * @return Game[]
     */

    // TODO Mettre une pagination --> 10 jeu par 10 ?
    public function fetchAll(): array
    {
        return $this->findAll();
    }

    /**
     * Fetch the most recent games.
     *
     * @return Game[]
     */
    public function findLatest(int $limit = 6): array
    {
        return $this->createQueryBuilder('g')
            ->orderBy('g.released_date', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Search games by title.
     *
     * @return Game[]
     */
    public function searchByTitle(string $query): array
    {
        return $this->createQueryBuilder('g')
            ->andWhere('g.title LIKE :query')
            ->setParameter('query', '%' . $query . '%')
            ->orderBy('g.title', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
