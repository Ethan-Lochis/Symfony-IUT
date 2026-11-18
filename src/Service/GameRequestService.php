<?php

namespace App\Service;

use App\Entity\GameRequest;
use App\Entity\User;
use App\Enum\GameRequestStatus;
use App\Repository\GameRequestRepository;
use Doctrine\ORM\EntityManagerInterface;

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
}
