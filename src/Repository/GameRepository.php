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

        if (!empty($search)) {
            $qb->andWhere('g.title LIKE :search')
                ->setParameter('search', '%' . $search . '%');
        }

        return new Paginator($qb);
    }

    /**
     * @return Game[]
     */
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
