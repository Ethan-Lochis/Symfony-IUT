<?php

namespace App\Controller;

use App\Entity\GameRequest;
use App\Entity\User;
use App\Form\GameRequestType;
use App\Repository\GameRequestRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class GameRequestController extends AbstractController
{
    public const MAX_PENDING_REQUESTS = 3;

    #[Route('/game-requests', name: 'app_game_request_index', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        GameRequestRepository $gameRequestRepository,
        EntityManagerInterface $em
    ): Response {
        /** @var User|null $user */
        $user = $this->getUser();

        $sort = $request->query->get('sort', 'popular');
        if (!in_array($sort, ['popular', 'recent'], true)) {
            $sort = 'popular';
        }

        $status = $request->query->get('status', null);
        if ($status && !in_array($status, [GameRequest::STATUS_PENDING, GameRequest::STATUS_APPROVED, GameRequest::STATUS_REJECTED], true)) {
            $status = null;
        }

        $pendingCount = 0;
        $canSubmit = false;

        if ($user) {
            $pendingCount = $gameRequestRepository->countPendingByUser($user);
            $canSubmit = $pendingCount < self::MAX_PENDING_REQUESTS;
        }

        // Création du formulaire de proposition si utilisateur connecté
        $formView = null;
        if ($user) {
            $newGameRequest = new GameRequest();
            $form = $this->createForm(GameRequestType::class, $newGameRequest);
            $form->handleRequest($request);

            if ($form->isSubmitted()) {
                if (!$canSubmit) {
                    $this->addFlash('danger', sprintf('Vous avez déjà atteint la limite de %d propositions en cours d\'examen.', self::MAX_PENDING_REQUESTS));

                    return $this->redirectToRoute('app_game_request_index');
                }

                if ($form->isValid()) {
                    $newGameRequest->setRequestedBy($user);
                    $newGameRequest->setStatus(GameRequest::STATUS_PENDING);
                    // Auto-vote du créateur (+1 par défaut)
                    $newGameRequest->addUpvoter($user);

                    $em->persist($newGameRequest);
                    $em->flush();

                    $this->addFlash('success', 'Votre proposition de jeu a été soumise avec succès !');

                    return $this->redirectToRoute('app_game_request_index');
                }
            }

            $formView = $form->createView();
        }

        $gameRequests = $gameRequestRepository->findWallRequests($status, $sort);

        return $this->render('game_request/index.html.twig', [
            'gameRequests' => $gameRequests,
            'form' => $formView,
            'pendingCount' => $pendingCount,
            'maxPending' => self::MAX_PENDING_REQUESTS,
            'canSubmit' => $canSubmit,
            'currentSort' => $sort,
            'currentStatus' => $status,
        ]);
    }

    #[Route('/game-requests/{id}/vote', name: 'app_game_request_vote', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function vote(
        GameRequest $gameRequest,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        $token = $request->request->get('_token') ?: $request->headers->get('X-CSRF-TOKEN');
        if (!$this->isCsrfTokenValid('vote_request_' . $gameRequest->getId(), (string) $token)) {
            if ($request->isXmlHttpRequest() || str_contains($request->headers->get('Accept', ''), 'application/json')) {
                return new JsonResponse(['error' => 'Token CSRF invalide.'], Response::HTTP_FORBIDDEN);
            }
            $this->addFlash('danger', 'Action non autorisée (jeton invalide).');

            return $this->redirectToRoute('app_game_request_index');
        }

        
        if ($gameRequest->getStatus() !== GameRequest::STATUS_PENDING) {
            if ($request->isXmlHttpRequest() || str_contains($request->headers->get('Accept', ''), 'application/json')) {
                return new JsonResponse(['error' => 'Les votes sont clos pour cette demande.'], Response::HTTP_BAD_REQUEST);
            }
            $this->addFlash('warning', 'Les votes ne sont plus possibles sur les demandes déjà traitées.');

            return $this->redirectToRoute('app_game_request_index');
        }

        $isUpvoted = false;
        if ($gameRequest->isUpvotedBy($user)) {
            $gameRequest->removeUpvoter($user);
            $isUpvoted = false;
        } else {
            $gameRequest->addUpvoter($user);
            $isUpvoted = true;
        }

        $em->flush();

        if ($request->isXmlHttpRequest() || str_contains($request->headers->get('Accept', ''), 'application/json')) {
            return new JsonResponse([
                'success' => true,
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
        EntityManagerInterface $em
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        if ($gameRequest->getRequestedBy() !== $user) {
            throw $this->createAccessDeniedException('Vous ne pouvez pas supprimer cette proposition.');
        }

        if ($gameRequest->getStatus() !== GameRequest::STATUS_PENDING) {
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
}
