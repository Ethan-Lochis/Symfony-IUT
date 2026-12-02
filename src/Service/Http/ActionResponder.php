<?php

namespace App\Service\Http;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class ActionResponder
{
    public function __construct(
        private SafeRedirector $safeRedirector,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function wantsJson(Request $request): bool
    {
        return $request->isXmlHttpRequest()
            || in_array('application/json', $request->getAcceptableContentTypes(), true);
    }

    /**
     * @param array<string, mixed> $fallbackParams
     * @param array<string, mixed> $jsonData
     */
    public function success(
        Request $request,
        string $message,
        string $fallbackRoute,
        array $fallbackParams = [],
        array $jsonData = [],
        ?string $flashType = 'success',
        bool $useReferer = false,
        int $statusCode = Response::HTTP_OK,
    ): Response {
        return $this->respond(
            $request,
            true,
            $message,
            $flashType,
            $fallbackRoute,
            $fallbackParams,
            $jsonData,
            $statusCode,
            $useReferer,
        );
    }

    /**
     * @param array<string, mixed> $fallbackParams
     * @param array<string, mixed> $jsonData
     */
    public function error(
        Request $request,
        string $message,
        string $fallbackRoute,
        array $fallbackParams = [],
        array $jsonData = [],
        string $flashType = 'danger',
        bool $useReferer = false,
        int $statusCode = Response::HTTP_BAD_REQUEST,
    ): Response {
        return $this->respond(
            $request,
            false,
            $message,
            $flashType,
            $fallbackRoute,
            $fallbackParams,
            $jsonData,
            $statusCode,
            $useReferer,
        );
    }

    /**
     * @param array<string, mixed> $fallbackParams
     */
    public function invalidCsrf(
        Request $request,
        string $fallbackRoute,
        array $fallbackParams = [],
        string $message = 'Action non autorisée (jeton CSRF invalide).',
        bool $useReferer = false,
    ): Response {
        return $this->error(
            $request,
            $message,
            $fallbackRoute,
            $fallbackParams,
            useReferer: $useReferer,
            statusCode: Response::HTTP_FORBIDDEN,
        );
    }

    /**
     * @param array<string, mixed> $fallbackParams
     * @param array<string, mixed> $jsonData
     */
    private function respond(
        Request $request,
        bool $success,
        string $message,
        ?string $flashType,
        string $fallbackRoute,
        array $fallbackParams,
        array $jsonData,
        int $statusCode,
        bool $useReferer,
    ): Response {
        if ($this->wantsJson($request)) {
            return new JsonResponse([
                'success' => $success,
                'message' => $message,
                ...$jsonData,
            ], $statusCode);
        }

        if ($flashType !== null && $request->hasSession()) {
            $session = $request->getSession();
            if ($session instanceof FlashBagAwareSessionInterface) {
                $session->getFlashBag()->add($flashType, $message);
            }
        }

        if ($useReferer) {
            return $this->safeRedirector->redirectToSafeReferer($request, $fallbackRoute, $fallbackParams);
        }

        return new \Symfony\Component\HttpFoundation\RedirectResponse(
            $this->urlGenerator->generate($fallbackRoute, $fallbackParams)
        );
    }
}
