<?php

namespace App\Security\Voter;

use App\Entity\GameRequest;
use App\Entity\User;
use App\Enum\GameRequestStatus;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, GameRequest>
 */
final class GameRequestVoter extends Voter
{
    public const string DELETE = 'GAME_REQUEST_DELETE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::DELETE && $subject instanceof GameRequest;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        /** @var GameRequest $gameRequest */
        $gameRequest = $subject;

        return $gameRequest->getRequestedBy() === $user
            && $gameRequest->getStatus() === GameRequestStatus::PENDING;
    }
}
