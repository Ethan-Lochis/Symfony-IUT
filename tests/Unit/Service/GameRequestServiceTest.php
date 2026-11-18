<?php

namespace App\Tests\Unit\Service;

use App\Entity\GameRequest;
use App\Entity\User;
use App\Enum\GameRequestStatus;
use App\Repository\GameRequestRepository;
use App\Service\GameRequestService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class GameRequestServiceTest extends TestCase
{
    public function testToggleVoteThrowsDomainExceptionWhenNotPending(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::never())->method('wrapInTransaction');

        $repo = $this->createStub(GameRequestRepository::class);
        $service = new GameRequestService($em, $repo);

        $gameRequest = (new GameRequest())->setStatus(GameRequestStatus::APPROVED);
        $user = new User();

        $this->expectException(\DomainException::class);
        $service->toggleVote($gameRequest, $user);
    }

    public function testToggleVoteThrowsLogicExceptionWhenIdsAreMissing(): void
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $repo = $this->createStub(GameRequestRepository::class);
        $service = new GameRequestService($em, $repo);

        $gameRequest = (new GameRequest())->setStatus(GameRequestStatus::PENDING);
        $user = new User();

        $this->expectException(\LogicException::class);
        $service->toggleVote($gameRequest, $user);
    }

    public function testToggleVoteDelegatesAtomicallyInTransaction(): void
    {
        $gameRequest = (new GameRequest())->setStatus(GameRequestStatus::PENDING);
        $this->setEntityId($gameRequest, 42);

        $user = new User();
        $this->setEntityId($user, 7);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::once())
            ->method('wrapInTransaction')
            ->willReturnCallback(static fn (callable $callback): mixed => $callback($em));

        $repo = $this->createMock(GameRequestRepository::class);
        $repo->expects(self::once())
            ->method('toggleVoteAtomically')
            ->with(42, 7)
            ->willReturn(['isUpvoted' => true, 'upvotesCount' => 5]);

        $service = new GameRequestService($em, $repo);
        $result = $service->toggleVote($gameRequest, $user);

        self::assertSame(['isUpvoted' => true, 'upvotesCount' => 5], $result);
    }

    public function testDeleteRequestThrowsAccessDeniedForNonOwner(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::never())->method('remove');
        $em->expects(self::never())->method('flush');

        $repo = $this->createStub(GameRequestRepository::class);
        $service = new GameRequestService($em, $repo);

        $owner = new User();
        $other = new User();
        $gameRequest = (new GameRequest())
            ->setRequestedBy($owner)
            ->setStatus(GameRequestStatus::PENDING);

        $this->expectException(AccessDeniedException::class);
        $service->deleteRequest($gameRequest, $other);
    }

    public function testDeleteRequestThrowsDomainExceptionWhenNotPending(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::never())->method('remove');
        $em->expects(self::never())->method('flush');

        $repo = $this->createStub(GameRequestRepository::class);
        $service = new GameRequestService($em, $repo);

        $owner = new User();
        $gameRequest = (new GameRequest())
            ->setRequestedBy($owner)
            ->setStatus(GameRequestStatus::REJECTED);

        $this->expectException(\DomainException::class);
        $service->deleteRequest($gameRequest, $owner);
    }

    public function testDeleteRequestRemovesAndFlushesForOwnerWhenPending(): void
    {
        $owner = new User();
        $gameRequest = (new GameRequest())
            ->setRequestedBy($owner)
            ->setStatus(GameRequestStatus::PENDING);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::once())->method('remove')->with($gameRequest);
        $em->expects(self::once())->method('flush');

        $repo = $this->createStub(GameRequestRepository::class);
        $service = new GameRequestService($em, $repo);

        $service->deleteRequest($gameRequest, $owner);
    }

    public function testTransitionStatusUpdatesStatusAndFlushes(): void
    {
        $gameRequest = (new GameRequest())->setStatus(GameRequestStatus::PENDING);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::once())->method('flush');

        $repo = $this->createStub(GameRequestRepository::class);
        $service = new GameRequestService($em, $repo);

        $service->transitionStatus($gameRequest, GameRequestStatus::APPROVED);

        self::assertSame(GameRequestStatus::APPROVED, $gameRequest->getStatus());
    }

    private function setEntityId(object $entity, int $id): void
    {
        $ref = new \ReflectionProperty($entity, 'id');
        $ref->setValue($entity, $id);
    }
}
