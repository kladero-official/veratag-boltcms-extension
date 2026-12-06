<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

final readonly class ChannelPaths
{
    public function __construct(public string $dashboard, public string $configurations, public string $templates, public string $placements, public string $content, public string $settings, public JsonValue $json)
    {
        foreach ([$dashboard, $configurations, $templates, $placements, $content, $settings] as $path) {
            self::validate($path);
        }
    }

    private static function validate(string $path): void
    {
        $decoded = rawurldecode($path);
        if (
            preg_match('~[\x00-\x20\x7f?#\\\\:]~', $decoded) === 1
            || str_contains($decoded, '//')
            || preg_match('~(?:^|/)\.{1,2}(?:/|$)~', $decoded) === 1
        ) {
            throw IntegrationError::invalid('channel dashboard path');
        }
    }

    public function dashboardUrl(string $base): string
    {
        if (trim($this->dashboard, '/') === '') {
            return '';
        }
        if (filter_var($base, FILTER_VALIDATE_URL) === false || parse_url($base, PHP_URL_SCHEME) !== 'https') {
            throw IntegrationError::invalid('dashboard base URL');
        }
        return rtrim($base, '/') . '/' . ltrim($this->dashboard, '/');
    }
}
