<?php

namespace App\Controller;

use App\Entity\Game;
use App\Entity\UserGame;
use App\Repository\UserGameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class UserGameController extends AbstractController
{
    #[Route('/user/game', name: 'app_user_game')]
    public function index(): Response
    {
        return $this->render('user_game/index.html.twig', [
            'controller_name' => 'UserGameController',
        ]);
    }

    #[Route('/game/{id}/toggle', name: 'app_user_game_toggle', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function toggle(
        Game $game,
        Request $request,
        EntityManagerInterface $em,
        UserGameRepository $userGameRepository
    ): Response {
        $user = $this->getUser();

        // 1. Vérifier si le jeu est déjà dans la bibliothèque
        $existing = $userGameRepository->findOneBy([
            'user' => $user,
            'game' => $game,
        ]);

        if (!$existing) {
            // 2. Si non présent : on l'ajoute (status 'backlog' et addedAt sont gérés par le constructeur)
            $userGame = new UserGame();
            $userGame->setUser($user);
            $userGame->setGame($game);
            $em->persist($userGame);
            $this->addFlash('success', 'Jeu ajouté à votre bibliothèque !');
        } else {
            // 3. Si déjà présent : on le retire
            $em->remove($existing);
            $this->addFlash('info', 'Jeu retiré de votre bibliothèque.');
        }

        $em->flush();

        // 4. Redirection vers la page précédente si existante, sinon vers la page du jeu
        $referer = $request->headers->get('referer');
        if ($referer) {
            return $this->redirect($referer);
        }

        return $this->redirectToRoute('app_game_show', [
            'id' => $game->getId(),
        ]);
    }

    #[Route('/game/{id}/status', name: 'app_user_game_status', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function status(
        Game $game,
        Request $request,
        EntityManagerInterface $em,
        UserGameRepository $userGameRepository
    ): Response {
        $user = $this->getUser();

        $userGame = $userGameRepository->findOneBy([
            'user' => $user,
            'game' => $game,
        ]);

        if (!$userGame) {
            $this->addFlash('error', "Ce jeu n'est pas dans votre bibliothèque.");

            return $this->redirectToRoute('app_game_show', [
                'id' => $game->getId(),
            ]);
        }

        $newStatus = $request->request->get('status');
        $validStatuses = [
            UserGame::STATUS_BACKLOG,
            UserGame::STATUS_IN_PROGRESS,
            UserGame::STATUS_COMPLETED,
            UserGame::STATUS_ABANDONED,
        ];

        if (in_array($newStatus, $validStatuses, true)) {
            $userGame->setStatus($newStatus);
            $em->flush();
            $this->addFlash('success', 'Statut du jeu mis à jour !');
        } else {
            $this->addFlash('error', 'Statut invalide.');
        }

        return $this->redirectToRoute('app_game_show', [
            'id' => $game->getId(),
        ]);
    }
}
