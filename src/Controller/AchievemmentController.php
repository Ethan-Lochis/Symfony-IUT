<?php

namespace App\Controller;
use App\Entity\Achievement;
use App\Entity\UserAchievement;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AchievemmentController extends AbstractController
{
    #[Route('/achievemment/{id}/unlock',methods: ['POST'], name: 'app_achievemment_unlock')]
    public function unlock(Achievement $achievement, EntityManagerInterface $em, \App\Repository\UserAchievementRepository $userAchievementRepository): Response
    {
        $user = $this->getUser();

        // Vérifier si le succès n'est pas déjà débloqué pour cet utilisateur
        $existing = $userAchievementRepository->findOneBy([
            'user' => $user,
            'achievement' => $achievement,
        ]);

        if (!$existing) {
            // 1. Instanciation de l'entité de liaison
            $userAchievement = new UserAchievement();
            $userAchievement->setUser($user);
            $userAchievement->setAchievement($achievement);
            $userAchievement->setUnlockedAt(new \DateTimeImmutable());

            // 2. Enregistrement en base de données
            $em->persist($userAchievement);
            $em->flush();
        } else {
            $em->remove($existing);
            $em->flush();
        }

        // 3. Redirection vers la page du jeu
        return $this->redirectToRoute('app_game_show', [
            'id' => $achievement->getGame()->getId(),
        ]);
    }
}
