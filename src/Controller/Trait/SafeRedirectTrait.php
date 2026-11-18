<?php

namespace App\Controller\Trait;

use App\Entity\Game;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

trait SafeRedirectTrait
{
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
}
