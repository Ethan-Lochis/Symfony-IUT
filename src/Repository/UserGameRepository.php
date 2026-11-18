<?php

namespace App\Repository;

use App\Entity\User;
use App\Entity\UserGame;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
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
        return $this->createQueryBuilder('ug')
            ->innerJoin('ug.game', 'g')
            ->addSelect('g')
            ->where('ug.user = :user')
            ->setParameter('user', $user)
            ->orderBy('ug.addedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    //    /**
    //     * @return UserGame[] Returns an array of UserGame objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('u')
    //            ->andWhere('u.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('u.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?UserGame
    //    {
    //        return $this->createQueryBuilder('u')
    //            ->andWhere('u.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
