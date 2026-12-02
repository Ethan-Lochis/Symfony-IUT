<?php

namespace App\Service\Http;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class SafeRedirector
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    /**
     * @param array<string, mixed> $fallbackParams
     */
    public function redirectToSafeReferer(
        Request $request,
        string $fallbackRoute,
        array $fallbackParams = [],
    ): RedirectResponse {
        $referer = $request->headers->get('referer');

        if (is_string($referer) && $this->isSafeRedirectUrl($referer, $request)) {
            return new RedirectResponse(trim($referer));
        }

        return new RedirectResponse($this->urlGenerator->generate($fallbackRoute, $fallbackParams));
    }

    public function isSafeRedirectUrl(string $url, Request $request): bool
    {
        $url = trim($url);
        if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url) === 1) {
            return false;
        }

        // Relative path: allow "/..." but reject "//host" or "/\host"
        if (str_starts_with($url, '/')) {
            return !str_starts_with($url, '//') && !str_starts_with($url, '/\\');
        }

        $parsed = parse_url($url);
        if (!is_array($parsed) || isset($parsed['user']) || isset($parsed['pass'])) {
            return false;
        }

        $scheme = strtolower($parsed['scheme'] ?? '');
        $host = strtolower($parsed['host'] ?? '');

        if ($scheme === '' || $scheme !== strtolower($request->getScheme()) || $host === '') {
            return false;
        }

        if ($host !== strtolower($request->getHost())) {
            return false;
        }

        $expectedPort = (int) $request->getPort();
        $urlPort = isset($parsed['port'])
            ? (int) $parsed['port']
            : ($scheme === 'https' ? 443 : 80);

        return $urlPort === $expectedPort;
    }
}
