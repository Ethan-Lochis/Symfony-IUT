<?php

namespace App\Service;

use App\Entity\GameRequest;
use App\Entity\User;
use App\Enum\GameRequestStatus;
use App\Repository\GameRequestRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class GameRequestService
{
    public const MAX_PENDING_REQUESTS = 3;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly GameRequestRepository $gameRequestRepository,
    ) {
    }

    /**
     * Crée une nouvelle proposition de jeu de manière atomique en vérifiant le quota
     * et en ajoutant l'auto-vote du créateur.
     *
     * @throws \DomainException si le quota de propositions en attente est atteint
     */
    public function createRequest(GameRequest $gameRequest, User $user): void
    {
        $this->em->wrapInTransaction(function () use ($gameRequest, $user): void {
            $pendingCount = $this->gameRequestRepository->countPendingByUser($user);
            if ($pendingCount >= self::MAX_PENDING_REQUESTS) {
                throw new \DomainException(sprintf(
                    'Vous avez déjà atteint la limite de %d propositions en cours d\'examen.',
                    self::MAX_PENDING_REQUESTS
                ));
            }

            $gameRequest->setRequestedBy($user);
            $gameRequest->setStatus(GameRequestStatus::PENDING);
            // Auto-vote du créateur (+1 par défaut)
            $gameRequest->addUpvoter($user);

            $this->em->persist($gameRequest);
        });
    }

    /**
     * Ajoute ou retire le vote d'un utilisateur sur une proposition en attente,
     * de manière atomique sans hydrater la collection $upvoters.
     *
     * @return array{isUpvoted: bool, upvotesCount: int}
     *
     * @throws \DomainException si la proposition n'est plus en attente
     */
    public function toggleVote(GameRequest $gameRequest, User $user): array
    {
        if ($gameRequest->getStatus() !== GameRequestStatus::PENDING) {
            throw new \DomainException('Les votes ne sont plus possibles sur les demandes déjà traitées.');
        }

        $gameRequestId = $gameRequest->getId();
        $userId = $user->getId();
        if ($gameRequestId === null || $userId === null) {
            throw new \LogicException('La proposition et l\'utilisateur doivent être persistés avant de voter.');
        }

        return $this->em->wrapInTransaction(
            fn (): array => $this->gameRequestRepository->toggleVoteAtomically($gameRequestId, $userId)
        );
    }

    /**
     * Supprime une proposition en attente appartenant à l'utilisateur.
     *
     * @throws AccessDeniedException si l'utilisateur n'est pas l'auteur de la proposition
     * @throws \DomainException si la proposition n'est plus en attente
     */
    public function deleteRequest(GameRequest $gameRequest, User $user): void
    {
        if ($gameRequest->getRequestedBy() !== $user) {
            throw new AccessDeniedException('Vous ne pouvez pas supprimer cette proposition.');
        }

        if ($gameRequest->getStatus() !== GameRequestStatus::PENDING) {
            throw new \DomainException('Seules les demandes en attente peuvent être retirées.');
        }

        $this->em->remove($gameRequest);
        $this->em->flush();
    }

    /**
     * Met à jour le statut d'une proposition et enregistre en base.
     */
    public function transitionStatus(GameRequest $gameRequest, GameRequestStatus $targetStatus): void
    {
        $gameRequest->setStatus($targetStatus);
        $this->em->flush();
    }
}
