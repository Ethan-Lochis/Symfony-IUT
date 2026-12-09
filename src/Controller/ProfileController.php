<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ChangePasswordType;
use App\Form\ProfileEditType;
use App\Repository\UserAchievementRepository;
use App\Service\UserAccountService;
use App\Service\UserLibraryStatsService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class ProfileController extends AbstractController
{
    #[Route('/profile', name: 'app_profile', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        EntityManagerInterface $em,
        UserLibraryStatsService $libraryStatsService,
        UserAchievementRepository $userAchievementRepository,
        UserAccountService $userAccountService,
        #[CurrentUser] User $user,
    ): Response {
        // 1. Formulaire de modification du profil (Pseudo)
        $originalUsername = $user->getUsername();
        $profileForm = $this->createForm(ProfileEditType::class, $user);
        $profileForm->handleRequest($request);

        if ($profileForm->isSubmitted() && $profileForm->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Votre profil a été mis à jour avec succès !');

            return $this->redirectToRoute('app_profile');
        }

        if ($profileForm->isSubmitted()) {
            // Restaure le pseudo en mémoire si la validation échoue pour ne pas polluer la navbar
            $user->setUsername($originalUsername);
        }

        // 2. Formulaire de changement de mot de passe
        $passwordForm = $this->createForm(ChangePasswordType::class);
        $passwordForm->handleRequest($request);

        if ($passwordForm->isSubmitted() && $passwordForm->isValid()) {
            /** @var string $newPassword */
            $newPassword = $passwordForm->get('newPassword')->getData();
            $userAccountService->changePassword($user, $newPassword);

            $this->addFlash('success', 'Votre mot de passe a été modifié avec succès !');

            return $this->redirectToRoute('app_profile');
        }

        // 3. Calcul des statistiques de progression du joueur
        $stats = $libraryStatsService->getProfileStats($user);

        // 4. Derniers succès débloqués
        $recentAchievements = $userAchievementRepository->findLatestForUser($user, 6);

        return $this->render('profile/index.html.twig', [
            'user' => $user,
            'profileForm' => $profileForm,
            'passwordForm' => $passwordForm,
            'totalGames' => $stats->totalGames,
            'totalAchievementsUnlocked' => $stats->totalAchievementsUnlocked,
            'totalAchievementsPossible' => $stats->totalAchievementsPossible,
            'completed100PercentGames' => $stats->completed100PercentGames,
            'globalCompletionPercent' => $stats->globalCompletionPercent,
            'recentAchievements' => $recentAchievements,
        ]);
    }
}
