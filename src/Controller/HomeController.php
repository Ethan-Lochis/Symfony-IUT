<?php

namespace App\Controller;

use App\Entity\User;
use App\Enum\UserGameStatus;
use App\Form\UserGameStatusType;
use App\Repository\GameRepository;
use App\Service\UserLibraryStatsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class HomeController extends AbstractController
{
    private const int ITEMS_PER_PAGE = 12;

    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(
        Request $request,
        UserLibraryStatsService $libraryStatsService,
        GameRepository $gameRepository,
        #[CurrentUser] ?User $user = null,
    ): Response {
        if ($user === null) {
            return $this->render('home/index.html.twig', [
                'userGames' => [],
                'gameStats' => [],
                'statusCounts' => [],
                'statusForms' => [],
                'sampleGames' => $gameRepository->findLatest(6),
                'currentStatus' => null,
                'page' => 1,
                'totalPages' => 1,
            ]);
        }

        $statusParam = $request->query->get('status');
        $status = is_string($statusParam) ? UserGameStatus::tryFrom($statusParam) : null;
        $page = max(1, $request->query->getInt('page', 1));

        $overview = $libraryStatsService->getPaginatedLibraryOverview($user, $status, $page, self::ITEMS_PER_PAGE);
        $totalItems = $status !== null
            ? ($overview->statusCounts[$status->value] ?? 0)
            : ($overview->statusCounts['all'] ?? 0);
        $totalPages = max(1, (int) ceil($totalItems / self::ITEMS_PER_PAGE));

        $statusForms = [];
        foreach ($overview->userGames as $userGame) {
            $gameId = $userGame->getGame()?->getId();
            if ($gameId !== null) {
                $statusForms[$gameId] = $this->createForm(UserGameStatusType::class, [
                    'status' => $userGame->getStatus(),
                ], [
                    'action' => $this->generateUrl('app_user_game_status', ['id' => $gameId]),
                    'csrf_token_id' => 'user_game_status_' . $gameId,
                ])->createView();
            }
        }

        return $this->render('home/index.html.twig', [
            'userGames' => $overview->userGames,
            'gameStats' => $overview->gameStats,
            'statusCounts' => $overview->statusCounts,
            'statusForms' => $statusForms,
            'sampleGames' => [],
            'currentStatus' => $status?->value,
            'page' => $page,
            'totalPages' => $totalPages,
        ]);
    }
}
