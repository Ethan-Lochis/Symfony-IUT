<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\GameRepository;
use App\Repository\UserGameRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        UserGameRepository $userGameRepository,
        GameRepository $gameRepository
    ): Response {
        /** @var User|null $user */
        $user = $this->getUser();

        if (!$user) {
            return $this->render('home/index.html.twig', [
                'userGames' => [],
                'gameStats' => [],
                'statusCounts' => [],
                'sampleGames' => $gameRepository->findLatest(6),
            ]);
        }

        $userGames = $userGameRepository->findBy(['user' => $user], ['addedAt' => 'DESC']);

        // Collecter les IDs de succès débloqués
        $unlockedAchievementIds = [];
        foreach ($user->getUserAchievements() as $ua) {
            $unlockedAchievementIds[$ua->getAchievement()->getId()] = true;
        }

        // Calculer les statistiques de progression par jeu et compter par statut
        $gameStats = [];
        $statusCounts = [
            'all' => count($userGames),
            'backlog' => 0,
            'in_progress' => 0,
            'completed' => 0,
            'abandoned' => 0,
        ];

        foreach ($userGames as $ug) {
            $status = $ug->getStatus() ?? 'backlog';
            if (isset($statusCounts[$status])) {
                $statusCounts[$status]++;
            }

            $game = $ug->getGame();
            $achievements = $game->getAchievements();
            $total = count($achievements);
            $unlocked = 0;

            foreach ($achievements as $ach) {
                if (isset($unlockedAchievementIds[$ach->getId()])) {
                    $unlocked++;
                }
            }

            $gameStats[$game->getId()] = [
                'total' => $total,
                'unlocked' => $unlocked,
                'percent' => $total > 0 ? (int) round(($unlocked / $total) * 100) : 0,
            ];
        }

        return $this->render('home/index.html.twig', [
            'userGames' => $userGames,
            'gameStats' => $gameStats,
            'statusCounts' => $statusCounts,
            'sampleGames' => [],
        ]);
    }
}
