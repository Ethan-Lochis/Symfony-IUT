<?php

namespace App\Controller;

use App\Entity\Game;
use App\Entity\User;
use App\Entity\UserGame;
use App\Form\UserGameStatusType;
use App\Form\UserGameToggleType;
use App\Repository\UserGameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class UserGameController extends AbstractController
{
    #[Route('/game/{id}/toggle', name: 'app_user_game_toggle', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function toggle(
        Game $game,
        Request $request,
        EntityManagerInterface $em,
        UserGameRepository $userGameRepository
    ): Response {
        $form = $this->createForm(UserGameToggleType::class);
        $form->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Action non autorisée (jeton CSRF invalide).',
                ], Response::HTTP_BAD_REQUEST);
            }

            $this->addFlash('error', 'Action non autorisée (jeton CSRF invalide).');

            return $this->redirectToSafeReferer($request, $game);
        }

        $user = $this->getAuthenticatedUser();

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
                'statusLabel' => $inLibrary ? 'À faire' : null,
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
        UserGameRepository $userGameRepository
    ): Response {
        $user = $this->getAuthenticatedUser();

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

    private function redirectToSafeReferer(Request $request, Game $game): Response
    {
        $referer = $request->headers->get('referer');

        if (is_string($referer) && $this->isSafeRedirectUrl($referer, $request)) {
            return $this->redirect(trim($referer));
        }

        return $this->redirectToRoute('app_game_show', [
            'id' => $game->getId(),
        ]);
    }

    private function isSafeRedirectUrl(string $url, Request $request): bool
    {
        $url = trim($url);
        if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url) === 1) {
            return false;
        }

        // Chemin relatif : autoriser "/..." mais rejeter "//host" ou "/\host"
        if (str_starts_with($url, '/')) {
            return !str_starts_with($url, '//') && !str_starts_with($url, '/\\');
        }

        $parsed = parse_url($url);
        if (!is_array($parsed) || isset($parsed['user']) || isset($parsed['pass'])) {
            return false;
        }

        $scheme = strtolower($parsed['scheme'] ?? '');
        $host = strtolower($parsed['host'] ?? '');

        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }

        if ($host !== strtolower($request->getHost())) {
            return false;
        }

        if (isset($parsed['port']) && (int) $parsed['port'] !== (int) $request->getPort()) {
            return false;
        }

        return true;
    }

    private function getAuthenticatedUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}
