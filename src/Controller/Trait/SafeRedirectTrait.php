<?php

namespace App\Controller\Trait;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

trait SafeRedirectTrait
{
    /**
     * @param array<string, mixed> $fallbackParams
     */
    private function redirectToSafeReferer(Request $request, string $fallbackRoute, array $fallbackParams = []): Response
    {
        $referer = $request->headers->get('referer');

        if (is_string($referer) && $this->isSafeRedirectUrl($referer, $request)) {
            return $this->redirect(trim($referer));
        }

        return $this->redirectToRoute($fallbackRoute, $fallbackParams);
    }

    private function wantsJson(Request $request): bool
    {
        return $request->isXmlHttpRequest()
            || str_contains((string) $request->headers->get('Accept', ''), 'application/json');
    }

    /**
     * @param array<string, mixed> $fallbackParams
     * @param array<string, mixed> $jsonData
     */
    private function respondToAction(
        Request $request,
        bool $success,
        string $message,
        string $flashType,
        string $fallbackRoute,
        array $fallbackParams = [],
        array $jsonData = [],
        int $statusCode = Response::HTTP_OK,
        bool $useReferer = false,
    ): Response {
        if ($this->wantsJson($request)) {
            return new JsonResponse([
                'success' => $success,
                'message' => $message,
                ...$jsonData,
            ], $statusCode);
        }

        if ($flashType !== '') {
            $this->addFlash($flashType, $message);
        }

        return $useReferer
            ? $this->redirectToSafeReferer($request, $fallbackRoute, $fallbackParams)
            : $this->redirectToRoute($fallbackRoute, $fallbackParams);
    }

    /**
     * @param array<string, mixed> $fallbackParams
     */
    private function respondInvalidCsrf(
        Request $request,
        string $fallbackRoute,
        array $fallbackParams = [],
        string $message = 'Action non autorisée (jeton CSRF invalide).',
        bool $useReferer = false,
    ): Response {
        return $this->respondToAction(
            $request,
            false,
            $message,
            'danger',
            $fallbackRoute,
            $fallbackParams,
            statusCode: Response::HTTP_FORBIDDEN,
            useReferer: $useReferer,
        );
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
