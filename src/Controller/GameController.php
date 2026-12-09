<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\UserGameStatusType;
use App\Repository\GameRepository;
use App\Repository\UserAchievementRepository;
use App\Repository\UserGameRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class GameController extends AbstractController
{
    #[Route('/games', name: 'app_game_index', methods: ['GET'])]
    public function index(
        Request $request,
        GameRepository $gameRepository,
        UserGameRepository $userGameRepository,
        #[CurrentUser] ?User $user = null,
    ): Response {
        $search = trim($request->query->get('q', ''));
        $page = max(1, $request->query->getInt('page', 1));
        $limit = 12;

        $paginator = $gameRepository->findPaginated($page, $limit, $search);
        $totalItems = count($paginator);
        $totalPages = max(1, (int) ceil($totalItems / $limit));
        $hasMore = $page < $totalPages;
        $games = iterator_to_array($paginator);

        $userGamesByGameId = [];

        if ($user !== null && !empty($games)) {
            $userGames = $userGameRepository->findBy([
                'user' => $user,
                'game' => $games,
            ]);
            foreach ($userGames as $ug) {
                $gameId = $ug->getGame()?->getId();
                if ($gameId !== null) {
                    $userGamesByGameId[$gameId] = $ug;
                }
            }
        }

        // Si requête AJAX pour le scroll infini
        if ($request->query->getBoolean('ajax') || $request->isXmlHttpRequest()) {
            return $this->render('game/_game_cards.html.twig', [
                'games' => $games,
                'userGamesByGameId' => $userGamesByGameId,
                'hasMore' => $hasMore,
                'page' => $page,
                'totalPages' => $totalPages,
            ]);
        }

        return $this->render('game/index.html.twig', [
            'games' => $games,
            'userGamesByGameId' => $userGamesByGameId,
            'search' => $search,
            'page' => $page,
            'totalPages' => $totalPages,
            'hasMore' => $hasMore,
            'totalItems' => $totalItems,
        ]);
    }

    #[Route('/game/{id}', name: 'app_game_show', methods: ['GET'])]
    public function show(
        int $id,
        GameRepository $gameRepository,
        UserAchievementRepository $userAchievementRepository,
        UserGameRepository $userGameRepository,
        #[CurrentUser] ?User $user = null,
    ): Response {
        $game = $gameRepository->findWithDetails($id);
        if ($game === null) {
            throw $this->createNotFoundException('Jeu introuvable.');
        }

        $unlockedAchievementIds = [];
        $userGame = null;
        $statusForm = null;

        if ($user !== null) {
            $userGame = $userGameRepository->findOneBy([
                'user' => $user,
                'game' => $game,
            ]);

            if ($userGame !== null) {
                $statusForm = $this->createForm(UserGameStatusType::class, [
                    'status' => $userGame->getStatus(),
                ], [
                    'action' => $this->generateUrl('app_user_game_status', ['id' => $game->getId()]),
                    'csrf_token_id' => 'user_game_status_' . $game->getId(),
                ])->createView();
            }

            $unlockedAchievementIds = $userAchievementRepository->findUnlockedAchievementIdsForGame($user, $game);
        }

        return $this->render('game/show.html.twig', [
            'game' => $game,
            'unlockedAchievementIds' => $unlockedAchievementIds,
            'userGame' => $userGame,
            'statusForm' => $statusForm,
        ]);
    }
}
