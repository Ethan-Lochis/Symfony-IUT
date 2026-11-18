<?php

namespace App\Controller;

use App\Entity\Achievement;
use App\Entity\User;
use App\Service\UserLibraryService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class AchievementController extends AbstractController
{
    #[Route('/achievement/{id}/unlock', methods: ['POST'], name: 'app_achievement_unlock')]
    #[IsGranted('ROLE_USER')]
    public function unlock(
        Achievement $achievement,
        Request $request,
        UserLibraryService $userLibraryService,
        #[CurrentUser] User $user
    ): Response {
        $game = $achievement->getGame();
        if ($game === null || $game->getId() === null) {
            $this->addFlash('danger', "Ce succès n'est associé à aucun jeu.");

            return $this->redirectToRoute('app_home');
        }

        $submittedToken = $request->getPayload()->getString('_token');
        if (!$this->isCsrfTokenValid('achievement_unlock_' . $achievement->getId(), $submittedToken)) {
            $this->addFlash('danger', 'Action non autorisée (jeton CSRF invalide).');

            return $this->redirectToRoute('app_game_show', [
                'id' => $game->getId(),
            ]);
        }

        try {
            $unlocked = $userLibraryService->toggleAchievement($user, $achievement);
            $this->addFlash(
                $unlocked ? 'success' : 'info',
                $unlocked ? 'Succès débloqué !' : 'Succès verrouillé à nouveau.'
            );
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_game_show', [
            'id' => $game->getId(),
        ]);
    }
}
