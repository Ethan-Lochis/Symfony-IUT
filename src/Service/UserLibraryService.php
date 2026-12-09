<?php

namespace App\Service;

use App\Dto\ToggleGameResult;
use App\Entity\Achievement;
use App\Entity\Game;
use App\Entity\User;
use App\Entity\UserAchievement;
use App\Entity\UserGame;
use App\Enum\UserGameStatus;
use App\Repository\UserAchievementRepository;
use App\Repository\UserGameRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;

final readonly class UserLibraryService
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserGameRepository $userGameRepository,
        private UserAchievementRepository $userAchievementRepository,
    ) {
    }

    /**
     * Ajoute ou retire un jeu de la bibliothèque de l'utilisateur.
     */
    public function toggleGame(User $user, Game $game): ToggleGameResult
    {
        $existing = $this->userGameRepository->findOneBy([
            'user' => $user,
            'game' => $game,
        ]);

        if ($existing === null) {
            $userGame = (new UserGame())
                ->setUser($user)
                ->setGame($game);

            $this->em->persist($userGame);
            try {
                $this->em->flush();
            } catch (UniqueConstraintViolationException) {
                return new ToggleGameResult(
                    inLibrary: true,
                    status: UserGameStatus::BACKLOG,
                );
            }

            return new ToggleGameResult(
                inLibrary: true,
                status: $userGame->getStatus(),
            );
        }

        $this->em->wrapInTransaction(function () use ($user, $game, $existing): void {
            $this->userAchievementRepository->deleteForUserAndGame($user, $game);
            $this->em->remove($existing);
        });

        return new ToggleGameResult(
            inLibrary: false,
            status: null,
        );
    }

    /**
     * Met à jour le statut d'un jeu présent dans la bibliothèque de l'utilisateur.
     *
     * @throws \DomainException si le jeu n'est pas dans la bibliothèque
     */
    public function updateStatus(User $user, Game $game, UserGameStatus $status): void
    {
        $userGame = $this->userGameRepository->findOneBy([
            'user' => $user,
            'game' => $game,
        ]);

        if ($userGame === null) {
            throw new \DomainException("Ce jeu n'est pas dans votre bibliothèque.");
        }

        $userGame->setStatus($status);
        $this->em->flush();
    }

    /**
     * Débloque ou verrouille à nouveau un succès pour un jeu de la bibliothèque.
     *
     * @return bool true si le succès vient d'être débloqué, false s'il vient d'être verrouillé à nouveau
     *
     * @throws \DomainException si le jeu n'est pas dans la bibliothèque
     */
    public function toggleAchievement(User $user, Achievement $achievement): bool
    {
        $game = $achievement->getGame();
        if ($game === null) {
            throw new \DomainException("Ce succès n'est associé à aucun jeu.");
        }

        $userGame = $this->userGameRepository->findOneBy([
            'user' => $user,
            'game' => $game,
        ]);

        if ($userGame === null) {
            throw new \DomainException('Vous devez ajouter ce jeu à votre bibliothèque avant de pouvoir modifier ses succès.');
        }

        $existing = $this->userAchievementRepository->findOneBy([
            'user' => $user,
            'achievement' => $achievement,
        ]);

        if ($existing === null) {
            $userAchievement = (new UserAchievement())
                ->setUser($user)
                ->setAchievement($achievement)
                ->setUnlockedAt(new \DateTimeImmutable());

            $this->em->persist($userAchievement);
            try {
                $this->em->flush();
            } catch (UniqueConstraintViolationException) {
                return true;
            }

            return true;
        }

        $this->em->remove($existing);
        $this->em->flush();

        return false;
    }
}
