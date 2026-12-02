<?php

namespace App\Tests\Unit\Service;

use App\Dto\VoteResult;
use App\Entity\GameRequest;
use App\Entity\GameRequestVote;
use App\Entity\User;
use App\Enum\GameRequestStatus;
use App\Repository\GameRequestRepository;
use App\Repository\GameRequestVoteRepository;
use App\Service\GameRequestService;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

final class GameRequestServiceTest extends TestCase
{
    public function testToggleVoteThrowsDomainExceptionWhenNotPending(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::never())->method('wrapInTransaction');

        $repo = $this->createStub(GameRequestRepository::class);
        $voteRepo = $this->createStub(GameRequestVoteRepository::class);
        $service = new GameRequestService($em, $repo, $voteRepo);

        $gameRequest = (new GameRequest())->setStatus(GameRequestStatus::APPROVED);
        $user = new User();

        $this->expectException(\DomainException::class);
        $service->toggleVote($gameRequest, $user);
    }

    public function testToggleVoteThrowsLogicExceptionWhenIdsAreMissing(): void
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $repo = $this->createStub(GameRequestRepository::class);
        $voteRepo = $this->createStub(GameRequestVoteRepository::class);
        $service = new GameRequestService($em, $repo, $voteRepo);

        $gameRequest = (new GameRequest())->setStatus(GameRequestStatus::PENDING);
        $user = new User();

        $this->expectException(\LogicException::class);
        $service->toggleVote($gameRequest, $user);
    }

    public function testToggleVoteAddsVoteWhenNotYetVoted(): void
    {
        $gameRequest = (new GameRequest())->setStatus(GameRequestStatus::PENDING);
        $this->setEntityId($gameRequest, 42);

        $user = new User();
        $this->setEntityId($user, 7);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::once())
            ->method('wrapInTransaction')
            ->willReturnCallback(static fn (callable $callback): mixed => $callback($em));
        $em->expects(self::once())
            ->method('find')
            ->with(GameRequest::class, 42, LockMode::PESSIMISTIC_WRITE)
            ->willReturn($gameRequest);
        $em->expects(self::once())
            ->method('persist')
            ->with(self::callback(static fn (mixed $entity): bool => $entity instanceof GameRequestVote
                && $entity->getGameRequest() === $gameRequest
                && $entity->getUser() === $user));
        $em->expects(self::exactly(2))->method('flush');

        $repo = $this->createStub(GameRequestRepository::class);
        $voteRepo = $this->createMock(GameRequestVoteRepository::class);
        $voteRepo->expects(self::once())
            ->method('findOneByRequestAndUser')
            ->with($gameRequest, $user)
            ->willReturn(null);
        $voteRepo->expects(self::once())
            ->method('countByGameRequest')
            ->with($gameRequest)
            ->willReturn(5);

        $service = new GameRequestService($em, $repo, $voteRepo);
        $result = $service->toggleVote($gameRequest, $user);

        self::assertInstanceOf(VoteResult::class, $result);
        self::assertTrue($result->isUpvoted);
        self::assertSame(5, $result->upvotesCount);
        self::assertSame(5, $gameRequest->getUpvotesCount());
    }

    public function testToggleVoteRemovesVoteWhenAlreadyVoted(): void
    {
        $gameRequest = (new GameRequest())->setStatus(GameRequestStatus::PENDING);
        $this->setEntityId($gameRequest, 42);

        $user = new User();
        $this->setEntityId($user, 7);

        $existingVote = (new GameRequestVote())
            ->setGameRequest($gameRequest)
            ->setUser($user);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::once())
            ->method('wrapInTransaction')
            ->willReturnCallback(static fn (callable $callback): mixed => $callback($em));
        $em->expects(self::once())
            ->method('find')
            ->with(GameRequest::class, 42, LockMode::PESSIMISTIC_WRITE)
            ->willReturn($gameRequest);
        $em->expects(self::once())
            ->method('remove')
            ->with($existingVote);
        $em->expects(self::exactly(2))->method('flush');

        $repo = $this->createStub(GameRequestRepository::class);
        $voteRepo = $this->createMock(GameRequestVoteRepository::class);
        $voteRepo->expects(self::once())
            ->method('findOneByRequestAndUser')
            ->with($gameRequest, $user)
            ->willReturn($existingVote);
        $voteRepo->expects(self::once())
            ->method('countByGameRequest')
            ->with($gameRequest)
            ->willReturn(2);

        $service = new GameRequestService($em, $repo, $voteRepo);
        $result = $service->toggleVote($gameRequest, $user);

        self::assertInstanceOf(VoteResult::class, $result);
        self::assertFalse($result->isUpvoted);
        self::assertSame(2, $result->upvotesCount);
        self::assertSame(2, $gameRequest->getUpvotesCount());
    }

    public function testDeleteRequestThrowsDomainExceptionWhenNotPending(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::never())->method('remove');
        $em->expects(self::never())->method('flush');

        $repo = $this->createStub(GameRequestRepository::class);
        $voteRepo = $this->createStub(GameRequestVoteRepository::class);
        $service = new GameRequestService($em, $repo, $voteRepo);

        $owner = new User();
        $gameRequest = (new GameRequest())
            ->setRequestedBy($owner)
            ->setStatus(GameRequestStatus::REJECTED);

        $this->expectException(\DomainException::class);
        $service->deleteRequest($gameRequest);
    }

    public function testDeleteRequestRemovesAndFlushesWhenPending(): void
    {
        $owner = new User();
        $gameRequest = (new GameRequest())
            ->setRequestedBy($owner)
            ->setStatus(GameRequestStatus::PENDING);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::once())->method('remove')->with($gameRequest);
        $em->expects(self::once())->method('flush');

        $repo = $this->createStub(GameRequestRepository::class);
        $voteRepo = $this->createStub(GameRequestVoteRepository::class);
        $service = new GameRequestService($em, $repo, $voteRepo);

        $service->deleteRequest($gameRequest);
    }

    public function testTransitionStatusUpdatesStatusAndFlushes(): void
    {
        $gameRequest = (new GameRequest())->setStatus(GameRequestStatus::PENDING);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::once())->method('flush');

        $repo = $this->createStub(GameRequestRepository::class);
        $voteRepo = $this->createStub(GameRequestVoteRepository::class);
        $service = new GameRequestService($em, $repo, $voteRepo);

        $service->transitionStatus($gameRequest, GameRequestStatus::APPROVED);

        self::assertSame(GameRequestStatus::APPROVED, $gameRequest->getStatus());
    }

    private function setEntityId(object $entity, int $id): void
    {
        $ref = new \ReflectionProperty($entity, 'id');
        $ref->setValue($entity, $id);
    }
}
