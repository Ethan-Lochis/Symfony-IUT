<?php

namespace App\Repository;

use App\Entity\Game;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

use Doctrine\ORM\Tools\Pagination\Paginator;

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
     * Paginated games query.
     *
     * @return Paginator<Game>
     */
    public function findPaginated(int $page = 1, int $limit = 12, ?string $search = null): Paginator
    {
        $page = max(1, $page);
        $limit = max(1, $limit);

        $qb = $this->createQueryBuilder('g')
            ->orderBy('g.title', 'ASC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        if ($search !== null && $search !== '') {
            $escapedSearch = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
            $qb->andWhere("g.title LIKE :search ESCAPE '!'")
                ->setParameter('search', '%' . $escapedSearch . '%');
        }

        return new Paginator($qb);
    }

    /**
     * Fetch a game with its achievements, parent game, and DLCs in one query.
     */
    public function findWithDetails(int $id): ?Game
    {
        return $this->createQueryBuilder('g')
            ->leftJoin('g.achievements', 'a')
            ->addSelect('a')
            ->leftJoin('g.parentGame', 'pg')
            ->addSelect('pg')
            ->leftJoin('g.games', 'dlc')
            ->addSelect('dlc')
            ->where('g.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Fetch the most recent games.
     *
     * @return Game[]
     */
    public function findLatest(int $limit = 6): array
    {
        return $this->createQueryBuilder('g')
            ->orderBy('g.releasedDate', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
