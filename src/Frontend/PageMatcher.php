<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Frontend;

use Symfony\Component\HttpFoundation\Request;
use VeraTag\Bolt\Bootstrap\SiteOrigin;
use VeraTag\Bolt\Domain\IntegrationError;

final readonly class PageMatcher
{
    public function __construct(private SiteOrigin $origin)
    {
    }

    public function context(Request $request): PageContext
    {
        $site = $this->origin->url();
        if (strtolower($site) !== strtolower($request->getSchemeAndHttpHost())) {
            throw new IntegrationError('veratag_site_origin', 'Request host does not match canonical site URL.', 400);
        }
        $path = $request->getPathInfo();
        $url = $site . $request->getRequestUri();
        $languages = [];
        $order = 0;
        foreach (explode(',', $request->headers->get('Accept-Language') ?? '') as $part) {
            $part = trim($part);
            if (preg_match('/\A([A-Za-z]{1,8}(?:[-_][A-Za-z0-9]{1,8})*)(?:\s*;\s*q=(0(?:\.[0-9]{0,3})?|1(?:\.0{0,3})?))?\z/Di', $part, $match) !== 1) {
                continue;
            }
            $quality = isset($match[2]) ? (float) $match[2] : 1.0;
            if ($quality <= 0.0) {
                continue;
            }
            $languages[] = ['language' => str_replace('-', '_', $match[1]), 'quality' => $quality, 'order' => $order++];
        }
        usort($languages, static function (array $a, array $b): int {
            $byQuality = $b['quality'] <=> $a['quality'];
            return $byQuality !== 0 ? $byQuality : $a['order'] <=> $b['order'];
        });
        return new PageContext($site, $url, $path, $request->getLocale(), array_values(array_unique(array_column($languages, 'language'))));
    }

    public function matches(string $value, PageContext $context): bool
    {
        $normalized = $this->normalize($value);
        return $normalized === $this->normalize($context->url) || $normalized === $this->normalize($context->path);
    }

    private function normalize(string $value): string
    {
        $parts = parse_url($value);
        if ($parts === false || isset($parts['user']) || isset($parts['pass']) || (isset($parts['host']) !== isset($parts['scheme'])) || (isset($parts['scheme']) && !in_array(strtolower($parts['scheme']), ['http','https'], true))) {
            throw IntegrationError::invalid('page URL');
        }
        $path = rtrim($parts['path'] ?? '/', '/');
        if ($path === '') {
            $path = '/';
        }
        if (isset($parts['host'], $parts['scheme'])) {
            return strtolower($parts['scheme']) . '://' . strtolower($parts['host']) . (isset($parts['port']) ? ':' . $parts['port'] : '') . $path;
        }
        return $path;
    }
}
