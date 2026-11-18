<?php

namespace App\Controller;

use App\Controller\Trait\SafeRedirectTrait;
use App\Entity\Game;
use App\Entity\User;
use App\Enum\UserGameStatus;
use App\Service\UserLibraryService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class UserGameController extends AbstractController
{
    use SafeRedirectTrait;

    #[Route('/game/{id}/toggle', name: 'app_user_game_toggle', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function toggle(
        Game $game,
        Request $request,
        UserLibraryService $userLibraryService,
        #[CurrentUser] User $user
    ): Response {
        $submittedToken = $request->getPayload()->getString('_token');

        if (!$this->isCsrfTokenValid('user_game_toggle_' . $game->getId(), $submittedToken)) {
            return $this->respondInvalidCsrf(
                $request,
                'app_game_show',
                ['id' => $game->getId()],
                useReferer: true,
            );
        }

        $result = $userLibraryService->toggleGame($user, $game);
        $inLibrary = $result['inLibrary'];
        $status = $result['status'];
        $message = $inLibrary ? 'Jeu ajouté à votre bibliothèque !' : 'Jeu retiré de votre bibliothèque.';

        return $this->respondToAction(
            $request,
            true,
            $message,
            $inLibrary ? 'success' : 'info',
            'app_game_show',
            ['id' => $game->getId()],
            [
                'inLibrary' => $inLibrary,
                'status' => $status?->value,
                'statusLabel' => $status?->shortLabel(),
            ],
            useReferer: true,
        );
    }

    #[Route('/game/{id}/status', name: 'app_user_game_status', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function status(
        Game $game,
        Request $request,
        UserLibraryService $userLibraryService,
        #[CurrentUser] User $user
    ): Response {
        $submittedToken = $request->getPayload()->getString('_token');

        if (!$this->isCsrfTokenValid('user_game_status_' . $game->getId(), $submittedToken)) {
            $this->addFlash('danger', 'Action non autorisée (jeton CSRF invalide).');

            return $this->redirectToSafeReferer($request, 'app_game_show', ['id' => $game->getId()]);
        }

        $status = UserGameStatus::tryFrom($request->getPayload()->getString('status'));
        if ($status === null) {
            $this->addFlash('danger', 'Statut invalide.');

            return $this->redirectToSafeReferer($request, 'app_game_show', ['id' => $game->getId()]);
        }

        try {
            $userLibraryService->updateStatus($user, $game, $status);
            $this->addFlash('success', 'Statut du jeu mis à jour !');
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToSafeReferer($request, 'app_game_show', ['id' => $game->getId()]);
    }
}
