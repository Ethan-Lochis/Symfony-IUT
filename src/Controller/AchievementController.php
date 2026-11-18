<?php

namespace App\Controller;

use App\Entity\Achievement;
use App\Entity\User;
use App\Entity\UserAchievement;
use App\Repository\UserAchievementRepository;
use App\Repository\UserGameRepository;
use Doctrine\ORM\EntityManagerInterface;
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
        EntityManagerInterface $em,
        UserAchievementRepository $userAchievementRepository,
        UserGameRepository $userGameRepository,
        #[CurrentUser] User $user
    ): Response {
        $game = $achievement->getGame();

        $submittedToken = $request->getPayload()->getString('_token');
        if (!$this->isCsrfTokenValid('achievement_unlock_' . $achievement->getId(), $submittedToken)) {
            $this->addFlash('error', 'Action non autorisée (jeton CSRF invalide).');

            return $this->redirectToRoute('app_game_show', [
                'id' => $game->getId(),
            ]);
        }

        // 1. Vérifier si le jeu est bien dans la bibliothèque de l'utilisateur
        $userGame = $userGameRepository->findOneBy([
            'user' => $user,
            'game' => $game,
        ]);

        if (!$userGame) {
            $this->addFlash('error', 'Vous devez ajouter ce jeu à votre bibliothèque avant de pouvoir modifier ses succès.');

            return $this->redirectToRoute('app_game_show', [
                'id' => $game->getId(),
            ]);
        }

        // 2. Vérifier si le succès est déjà débloqué pour cet utilisateur
        $existing = $userAchievementRepository->findOneBy([
            'user' => $user,
            'achievement' => $achievement,
        ]);

        if (!$existing) {
            $userAchievement = new UserAchievement();
            $userAchievement->setUser($user);
            $userAchievement->setAchievement($achievement);
            $userAchievement->setUnlockedAt(new \DateTimeImmutable());

            $em->persist($userAchievement);
            $this->addFlash('success', 'Succès débloqué !');
        } else {
            $em->remove($existing);
            $this->addFlash('info', 'Succès verrouillé à nouveau.');
        }

        $em->flush();

        // 3. Redirection vers la page du jeu
        return $this->redirectToRoute('app_game_show', [
            'id' => $game->getId(),
        ]);
    }
}
