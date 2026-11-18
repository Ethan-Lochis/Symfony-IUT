<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\UserGameStatusType;
use App\Repository\GameRepository;
use App\Service\UserLibraryStatsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        UserLibraryStatsService $libraryStatsService,
        GameRepository $gameRepository
    ): Response {
        /** @var User|null $user */
        $user = $this->getUser();

        if (!$user) {
            return $this->render('home/index.html.twig', [
                'userGames' => [],
                'gameStats' => [],
                'statusCounts' => [],
                'statusForms' => [],
                'sampleGames' => $gameRepository->findLatest(6),
            ]);
        }

        $overview = $libraryStatsService->getLibraryOverview($user);
        $userGames = $overview['userGames'];

        $statusForms = [];
        foreach ($userGames as $ug) {
            $gameId = $ug->getGame()->getId();
            $statusForms[$gameId] = $this->createForm(UserGameStatusType::class, $ug, [
                'action' => $this->generateUrl('app_user_game_status', ['id' => $gameId]),
            ])->createView();
        }

        return $this->render('home/index.html.twig', [
            'userGames' => $userGames,
            'gameStats' => $overview['gameStats'],
            'statusCounts' => $overview['statusCounts'],
            'statusForms' => $statusForms,
            'sampleGames' => [],
        ]);
    }
}
