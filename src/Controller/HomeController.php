<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\GameRepository;
use App\Service\UserLibraryStatsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(
        UserLibraryStatsService $libraryStatsService,
        GameRepository $gameRepository,
        #[CurrentUser] ?User $user = null,
    ): Response {
        if ($user === null) {
            return $this->render('home/index.html.twig', [
                'userGames' => [],
                'gameStats' => [],
                'statusCounts' => [],
                'sampleGames' => $gameRepository->findLatest(6),
            ]);
        }

        $overview = $libraryStatsService->getLibraryOverview($user);

        return $this->render('home/index.html.twig', [
            'userGames' => $overview->userGames,
            'gameStats' => $overview->gameStats,
            'statusCounts' => $overview->statusCounts,
            'sampleGames' => [],
        ]);
    }
}
