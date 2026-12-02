<?php

namespace App\Service;

use App\Dto\VoteResult;
use App\Entity\GameRequest;
use App\Entity\GameRequestVote;
use App\Entity\User;
use App\Enum\GameRequestStatus;
use App\Repository\GameRequestRepository;
use App\Repository\GameRequestVoteRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final class GameRequestService
{
    public const MAX_PENDING_REQUESTS = 3;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly GameRequestRepository $gameRequestRepository,
        private readonly GameRequestVoteRepository $gameRequestVoteRepository,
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
            $gameRequest->setUpvotesCount(1);

            $this->em->persist($gameRequest);

            // Auto-vote du créateur (+1 par défaut)
            $vote = (new GameRequestVote())
                ->setGameRequest($gameRequest)
                ->setUser($user);
            $this->em->persist($vote);
        });
    }

    /**
     * Ajoute ou retire le vote d'un utilisateur sur une proposition en attente,
     * de manière atomique via un verrou pessimiste et Doctrine ORM.
     *
     * @throws \DomainException si la proposition n'est plus en attente
     */
    public function toggleVote(GameRequest $gameRequest, User $user): VoteResult
    {
        if ($gameRequest->getStatus() !== GameRequestStatus::PENDING) {
            throw new \DomainException('Les votes ne sont plus possibles sur les demandes déjà traitées.');
        }

        $gameRequestId = $gameRequest->getId();
        $userId = $user->getId();
        if ($gameRequestId === null || $userId === null) {
            throw new \LogicException('La proposition et l\'utilisateur doivent être persistés avant de voter.');
        }

        return $this->em->wrapInTransaction(function () use ($gameRequestId, $user): VoteResult {
            $lockedRequest = $this->em->find(GameRequest::class, $gameRequestId, LockMode::PESSIMISTIC_WRITE);
            if ($lockedRequest === null) {
                throw new \LogicException('La proposition de jeu est introuvable.');
            }

            if ($lockedRequest->getStatus() !== GameRequestStatus::PENDING) {
                throw new \DomainException('Les votes ne sont plus possibles sur les demandes déjà traitées.');
            }

            $existingVote = $this->gameRequestVoteRepository->findOneByRequestAndUser($lockedRequest, $user);

            if ($existingVote !== null) {
                $this->em->remove($existingVote);
                $isUpvoted = false;
            } else {
                $vote = (new GameRequestVote())
                    ->setGameRequest($lockedRequest)
                    ->setUser($user);
                $this->em->persist($vote);
                $isUpvoted = true;
            }

            $this->em->flush();

            $upvotesCount = $this->gameRequestVoteRepository->countByGameRequest($lockedRequest);
            $lockedRequest->setUpvotesCount($upvotesCount);
            $this->em->flush();

            return new VoteResult(
                isUpvoted: $isUpvoted,
                upvotesCount: $upvotesCount,
            );
        });
    }

    /**
     * Supprime une proposition en attente.
     * L'autorisation est vérifiée en amont par GameRequestVoter (GAME_REQUEST_DELETE).
     *
     * @throws \DomainException si la proposition n'est plus en attente
     */
    public function deleteRequest(GameRequest $gameRequest): void
    {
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
