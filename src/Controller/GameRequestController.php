<?php

namespace App\Controller;

use App\Entity\GameRequest;
use App\Entity\User;
use App\Enum\GameRequestStatus;
use App\Form\GameRequestType;
use App\Repository\GameRequestRepository;
use App\Service\GameRequestService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class GameRequestController extends AbstractController
{
    public const MAX_PENDING_REQUESTS = GameRequestService::MAX_PENDING_REQUESTS;
    private const ITEMS_PER_PAGE = 12;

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

        $status = $request->query->get('status');
        if ($status !== null && GameRequestStatus::tryFrom((string) $status) === null) {
            $status = null;
        }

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
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    #[Route('/game-requests/{id}/vote', name: 'app_game_request_vote', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function vote(
        GameRequest $gameRequest,
        Request $request,
        EntityManagerInterface $em,
        #[CurrentUser] User $user,
    ): Response {
        $token = $request->request->get('_token') ?: $request->headers->get('X-CSRF-TOKEN');
        if (!$this->isCsrfTokenValid('vote_request_' . $gameRequest->getId(), (string) $token)) {
            if ($this->wantsJson($request)) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Token CSRF invalide.',
                ], Response::HTTP_FORBIDDEN);
            }
            $this->addFlash('danger', 'Action non autorisée (jeton invalide).');

            return $this->redirectToRoute('app_game_request_index');
        }

        if ($gameRequest->getStatus() !== GameRequestStatus::PENDING) {
            if ($this->wantsJson($request)) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Les votes sont clos pour cette demande.',
                ], Response::HTTP_BAD_REQUEST);
            }
            $this->addFlash('warning', 'Les votes ne sont plus possibles sur les demandes déjà traitées.');

            return $this->redirectToRoute('app_game_request_index');
        }

        if ($gameRequest->isUpvotedBy($user)) {
            $gameRequest->removeUpvoter($user);
            $isUpvoted = false;
        } else {
            $gameRequest->addUpvoter($user);
            $isUpvoted = true;
        }

        $em->flush();

        if ($this->wantsJson($request)) {
            return new JsonResponse([
                'success' => true,
                'message' => $isUpvoted ? 'Vote enregistré.' : 'Vote retiré.',
                'isUpvoted' => $isUpvoted,
                'upvotesCount' => $gameRequest->getUpvotesCount(),
            ]);
        }

        return $this->redirectToRoute('app_game_request_index');
    }

    #[Route('/game-requests/{id}/delete', name: 'app_game_request_delete', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function delete(
        GameRequest $gameRequest,
        Request $request,
        EntityManagerInterface $em,
        #[CurrentUser] User $user,
    ): Response {
        if ($gameRequest->getRequestedBy() !== $user) {
            throw $this->createAccessDeniedException('Vous ne pouvez pas supprimer cette proposition.');
        }

        if ($gameRequest->getStatus() !== GameRequestStatus::PENDING) {
            $this->addFlash('warning', 'Seules les demandes en attente peuvent être retirées.');

            return $this->redirectToRoute('app_game_request_index');
        }

        if (!$this->isCsrfTokenValid('delete_request_' . $gameRequest->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('app_game_request_index');
        }

        $em->remove($gameRequest);
        $em->flush();

        $this->addFlash('success', 'Votre proposition a bien été supprimée. Votre quota a été libéré.');

        return $this->redirectToRoute('app_game_request_index');
    }

    private function renderWall(
        GameRequestRepository $gameRequestRepository,
        ?User $user,
        string $sort,
        ?string $status,
        int $page,
        ?FormInterface $form = null,
        int $statusCode = Response::HTTP_OK,
    ): Response {
        $paginator = $gameRequestRepository->findWallRequests($status, $sort, $page, self::ITEMS_PER_PAGE);
        $totalItems = count($paginator);
        $totalPages = max(1, (int) ceil($totalItems / self::ITEMS_PER_PAGE));
        $gameRequests = iterator_to_array($paginator);

        $pendingCount = 0;
        $canSubmit = false;
        $upvotedRequestIds = [];
        $formView = null;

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
            $formView = $form->createView();
        }

        return $this->render('game_request/index.html.twig', [
            'gameRequests' => $gameRequests,
            'upvotedRequestIds' => $upvotedRequestIds,
            'form' => $formView,
            'pendingCount' => $pendingCount,
            'maxPending' => GameRequestService::MAX_PENDING_REQUESTS,
            'canSubmit' => $canSubmit,
            'currentSort' => $sort,
            'currentStatus' => $status,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalItems' => $totalItems,
        ], new Response(status: $statusCode));
    }

    private function wantsJson(Request $request): bool
    {
        return $request->isXmlHttpRequest()
            || str_contains((string) $request->headers->get('Accept', ''), 'application/json');
    }
}
