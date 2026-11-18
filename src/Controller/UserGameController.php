<?php

namespace App\Controller;

use App\Controller\Trait\SafeRedirectTrait;
use App\Entity\Game;
use App\Entity\User;
use App\Entity\UserGame;
use App\Enum\UserGameStatus;
use App\Form\UserGameStatusType;
use App\Repository\UserGameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class UserGameController extends AbstractController
{
    use SafeRedirectTrait;

    #[Route('/game/{id}/toggle', name: 'app_user_game_toggle', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function toggle(
        Game $game,
        Request $request,
        EntityManagerInterface $em,
        UserGameRepository $userGameRepository,
        #[CurrentUser] User $user
    ): Response {
        $submittedToken = (string) $request->request->get('_token');

        if (!$this->isCsrfTokenValid('user_game_toggle_' . $game->getId(), $submittedToken)) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Action non autorisée (jeton CSRF invalide).',
                ], Response::HTTP_BAD_REQUEST);
            }

            $this->addFlash('error', 'Action non autorisée (jeton CSRF invalide).');

            return $this->redirectToSafeReferer($request, $game);
        }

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
            $inLibrary = true;
            $status = $userGame->getStatus()->value;
            $message = 'Jeu ajouté à votre bibliothèque !';
        } else {
            // 3. Si déjà présent : on le retire
            $em->remove($existing);
            $inLibrary = false;
            $status = null;
            $message = 'Jeu retiré de votre bibliothèque.';
        }

        $em->flush();

        if ($request->isXmlHttpRequest()) {
            return new JsonResponse([
                'success' => true,
                'inLibrary' => $inLibrary,
                'status' => $status,
                'statusLabel' => $inLibrary ? UserGameStatus::BACKLOG->shortLabel() : null,
                'message' => $message,
            ]);
        }

        $this->addFlash($inLibrary ? 'success' : 'info', $message);

        // 4. Redirection vers la page précédente si sûre et existante, sinon vers la page du jeu
        return $this->redirectToSafeReferer($request, $game);
    }

    #[Route('/game/{id}/status', name: 'app_user_game_status', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function status(
        Game $game,
        Request $request,
        EntityManagerInterface $em,
        UserGameRepository $userGameRepository,
        #[CurrentUser] User $user
    ): Response {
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

        $form = $this->createForm(UserGameStatusType::class, $userGame);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Statut du jeu mis à jour !');
        } else {
            $this->addFlash('error', 'Statut ou jeton CSRF invalide.');
        }

        return $this->redirectToRoute('app_game_show', [
            'id' => $game->getId(),
        ]);
    }
}
