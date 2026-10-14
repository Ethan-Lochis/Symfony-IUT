<?php

namespace App\Controller;

use App\Entity\Game;
use App\Repository\UserAchievementRepository;
use App\Repository\UserGameRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class GameController extends AbstractController
{
    #[Route('/game/{id}', name: 'app_game_show')]
    public function show(
        Game $game,
        UserAchievementRepository $userAchievementRepository,
        UserGameRepository $userGameRepository
    ): Response {
        $unlockedAchievementIds = [];
        $userGame = null;
        $user = $this->getUser();

        if ($user) {
            $userGame = $userGameRepository->findOneBy([
                'user' => $user,
                'game' => $game,
            ]);

            // Récupère les IDs des succès débloqués par l'utilisateur connecté pour ce jeu
            $userAchievements = $userAchievementRepository->findBy([
                'user' => $user,
                'achievement' => $game->getAchievements()->toArray(),
            ]);

            foreach ($userAchievements as $userAchievement) {
                $unlockedAchievementIds[] = $userAchievement->getAchievement()->getId();
            }
        }

        return $this->render('game/show.html.twig', [
            'game' => $game,
            'unlockedAchievementIds' => $unlockedAchievementIds,
            'userGame' => $userGame,
        ]);
    }
}
