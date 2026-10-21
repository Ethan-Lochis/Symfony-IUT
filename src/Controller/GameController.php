<?php

namespace App\Controller;

use App\Entity\Game;
use App\Repository\GameRepository;
use App\Repository\UserAchievementRepository;
use App\Repository\UserGameRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class GameController extends AbstractController
{
    #[Route('/games', name: 'app_game_index')]
    public function index(
        Request $request,
        GameRepository $gameRepository,
        UserGameRepository $userGameRepository
    ): Response {
        $search = trim($request->query->get('q', ''));
        $page = max(1, $request->query->getInt('page', 1));
        $limit = 12;

        $paginator = $gameRepository->findPaginated($page, $limit, $search);
        $totalItems = count($paginator);
        $totalPages = (int) ceil($totalItems / $limit);
        $hasMore = $page < $totalPages;

        $user = $this->getUser();
        $userGamesByGameId = [];

        if ($user) {
            $userGames = $userGameRepository->findBy(['user' => $user]);
            foreach ($userGames as $ug) {
                $userGamesByGameId[$ug->getGame()->getId()] = $ug;
            }
        }

        // Si requête AJAX pour le scroll infini
        if ($request->query->getBoolean('ajax') || $request->isXmlHttpRequest()) {
            return $this->render('game/_game_cards.html.twig', [
                'games' => $paginator,
                'userGamesByGameId' => $userGamesByGameId,
                'hasMore' => $hasMore,
                'page' => $page,
                'totalPages' => $totalPages,
            ]);
        }

        return $this->render('game/index.html.twig', [
            'games' => $paginator,
            'userGamesByGameId' => $userGamesByGameId,
            'search' => $search,
            'page' => $page,
            'totalPages' => $totalPages,
            'hasMore' => $hasMore,
            'totalItems' => $totalItems,
        ]);
    }

    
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
