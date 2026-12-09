<?php

namespace App\Controller;

use App\Entity\Game;
use App\Entity\User;
use App\Enum\UserGameStatus;
use App\Form\UserGameStatusType;
use App\Service\Http\ActionResponder;
use App\Service\UserLibraryService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class UserGameController extends AbstractController
{
    public function __construct(
        private readonly ActionResponder $actionResponder,
    ) {
    }

    #[Route('/game/{id}/toggle', name: 'app_user_game_toggle', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function toggle(
        Game $game,
        Request $request,
        UserLibraryService $userLibraryService,
        #[CurrentUser] User $user,
    ): Response {
        $submittedToken = $request->getPayload()->getString('_token');

        if (!$this->isCsrfTokenValid('user_game_toggle_' . $game->getId(), $submittedToken)) {
            return $this->actionResponder->invalidCsrf(
                $request,
                'app_game_show',
                ['id' => $game->getId()],
                useReferer: true,
            );
        }

        $result = $userLibraryService->toggleGame($user, $game);
        $message = $result->inLibrary
            ? 'Jeu ajouté à votre bibliothèque !'
            : 'Jeu retiré de votre bibliothèque.';

        return $this->actionResponder->success(
            $request,
            $message,
            'app_game_show',
            ['id' => $game->getId()],
            [
                'inLibrary' => $result->inLibrary,
                'status' => $result->status?->value,
                'statusLabel' => $result->status?->shortLabel(),
            ],
            flashType: $result->inLibrary ? 'success' : 'info',
            useReferer: true,
        );
    }

    #[Route('/game/{id}/status', name: 'app_user_game_status', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function status(
        Game $game,
        Request $request,
        UserLibraryService $userLibraryService,
        #[CurrentUser] User $user,
    ): Response {
        $form = $this->createForm(UserGameStatusType::class, null, [
            'csrf_token_id' => 'user_game_status_' . $game->getId(),
        ]);
        $form->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->actionResponder->error(
                $request,
                'Statut invalide ou jeton de sécurité expiré.',
                'app_game_show',
                ['id' => $game->getId()],
                useReferer: true,
            );
        }

        $status = $form->get('status')->getData();
        if (!$status instanceof UserGameStatus) {
            return $this->actionResponder->error(
                $request,
                'Statut invalide.',
                'app_game_show',
                ['id' => $game->getId()],
                useReferer: true,
            );
        }

        try {
            $userLibraryService->updateStatus($user, $game, $status);

            return $this->actionResponder->success(
                $request,
                'Statut du jeu mis à jour !',
                'app_game_show',
                ['id' => $game->getId()],
                useReferer: true,
            );
        } catch (\DomainException $e) {
            return $this->actionResponder->error(
                $request,
                $e->getMessage(),
                'app_game_show',
                ['id' => $game->getId()],
                useReferer: true,
            );
        }
    }
}
