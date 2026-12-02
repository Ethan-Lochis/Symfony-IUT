<?php

namespace App\Controller;

use App\Entity\GameRequest;
use App\Entity\User;
use App\Enum\GameRequestStatus;
use App\Form\GameRequestType;
use App\Repository\GameRequestRepository;
use App\Service\GameRequestService;
use App\Service\Http\ActionResponder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class GameRequestController extends AbstractController
{
    private const ITEMS_PER_PAGE = 12;

    public function __construct(
        private readonly ActionResponder $actionResponder,
    ) {
    }

    #[Route('/game-requests', name: 'app_game_request_index', methods: ['GET'])]
    public function index(
        Request $request,
        GameRequestRepository $gameRequestRepository,
        #[CurrentUser] ?User $user = null,
    ): Response {
        $sort = $request->query->get('sort', 'popular');
        if (!in_array($sort, ['popular', 'recent'], true)) {
            $sort = 'popular';
        }

        $statusParam = $request->query->get('status');
        $status = is_string($statusParam) ? GameRequestStatus::tryFrom($statusParam) : null;

        $page = max(1, $request->query->getInt('page', 1));

        return $this->renderWall($gameRequestRepository, $user, $sort, $status, $page);
    }

    #[Route('/game-requests', name: 'app_game_request_submit', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function submit(
        Request $request,
        GameRequestRepository $gameRequestRepository,
        GameRequestService $gameRequestService,
        #[CurrentUser] User $user,
    ): Response {
        $newGameRequest = new GameRequest();
        $form = $this->createForm(GameRequestType::class, $newGameRequest, [
            'action' => $this->generateUrl('app_game_request_submit'),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $gameRequestService->createRequest($newGameRequest, $user);
                $this->addFlash('success', 'Votre proposition de jeu a été soumise avec succès !');
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }

            return $this->redirectToRoute('app_game_request_index');
        }

        return $this->renderWall(
            $gameRequestRepository,
            $user,
            'popular',
            null,
            1,
            $form,
        );
    }

    #[Route('/game-requests/{id}/vote', name: 'app_game_request_vote', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function vote(
        GameRequest $gameRequest,
        Request $request,
        GameRequestService $gameRequestService,
        #[CurrentUser] User $user,
    ): Response {
        $token = $request->getPayload()->getString('_token');
        if (!$this->isCsrfTokenValid('vote_request_' . $gameRequest->getId(), $token)) {
            return $this->actionResponder->invalidCsrf(
                $request,
                'app_game_request_index',
                message: 'Token CSRF invalide.',
            );
        }

        try {
            $result = $gameRequestService->toggleVote($gameRequest, $user);
        } catch (\DomainException) {
            $message = $this->actionResponder->wantsJson($request)
                ? 'Les votes sont clos pour cette demande.'
                : 'Les votes ne sont plus possibles sur les demandes déjà traitées.';

            return $this->actionResponder->error(
                $request,
                $message,
                'app_game_request_index',
                flashType: 'warning',
            );
        }

        return $this->actionResponder->success(
            $request,
            $result->isUpvoted ? 'Vote enregistré.' : 'Vote retiré.',
            'app_game_request_index',
            jsonData: [
                'isUpvoted' => $result->isUpvoted,
                'upvotesCount' => $result->upvotesCount,
            ],
            flashType: null,
        );
    }

    #[Route('/game-requests/{id}/delete', name: 'app_game_request_delete', methods: ['POST'])]
    #[IsGranted('GAME_REQUEST_DELETE', subject: 'gameRequest')]
    public function delete(
        GameRequest $gameRequest,
        Request $request,
        GameRequestService $gameRequestService,
    ): Response {
        if (!$this->isCsrfTokenValid('delete_request_' . $gameRequest->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('app_game_request_index');
        }

        try {
            $gameRequestService->deleteRequest($gameRequest);
            $this->addFlash('success', 'Votre proposition a bien été supprimée. Votre quota a été libéré.');
        } catch (\DomainException) {
            $this->addFlash('warning', 'Seules les demandes en attente peuvent être retirées.');
        }

        return $this->redirectToRoute('app_game_request_index');
    }

    private function renderWall(
        GameRequestRepository $gameRequestRepository,
        ?User $user,
        string $sort,
        ?GameRequestStatus $status,
        int $page,
        ?FormInterface $form = null,
    ): Response {
        $paginator = $gameRequestRepository->findWallRequests($status, $sort, $page, self::ITEMS_PER_PAGE);
        $totalItems = count($paginator);
        $totalPages = max(1, (int) ceil($totalItems / self::ITEMS_PER_PAGE));
        $gameRequests = iterator_to_array($paginator);

        $pendingCount = 0;
        $canSubmit = false;
        $upvotedRequestIds = [];

        if ($user !== null) {
            $pendingCount = $gameRequestRepository->countPendingByUser($user);
            $canSubmit = $pendingCount < GameRequestService::MAX_PENDING_REQUESTS;

            $requestIds = array_values(array_filter(array_map(
                static fn (GameRequest $gr): ?int => $gr->getId(),
                $gameRequests
            )));
            $upvotedRequestIds = $gameRequestRepository->findUpvotedRequestIdsByUser($user, $requestIds);

            $form ??= $this->createForm(GameRequestType::class, new GameRequest(), [
                'action' => $this->generateUrl('app_game_request_submit'),
            ]);
        }

        return $this->render('game_request/index.html.twig', [
            'gameRequests' => $gameRequests,
            'upvotedRequestIds' => $upvotedRequestIds,
            'form' => $form,
            'pendingCount' => $pendingCount,
            'maxPending' => GameRequestService::MAX_PENDING_REQUESTS,
            'canSubmit' => $canSubmit,
            'currentSort' => $sort,
            'currentStatus' => $status?->value,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalItems' => $totalItems,
        ]);
    }
}
