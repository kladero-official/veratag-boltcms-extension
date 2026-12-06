<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Http;

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

final readonly class AssetController
{
    public function serve(string $filename): Response
    {
        if (preg_match('~\A(?:admin|icons|logos|poppins|flags)/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_.-]+\z~D', $filename) !== 1 || str_contains($filename, '..')) {
            return new Response('', 404);
        }
        $root = dirname(__DIR__, 2) . '/assets';
        $path = realpath($root . '/' . $filename);
        if ($path === false || !str_starts_with($path, $root . '/') || !is_file($path) || is_link($root . '/' . $filename)) {
            return new Response('', 404);
        }
        $type = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'js' => 'application/javascript', 'css' => 'text/css', 'svg' => 'image/svg+xml', 'png' => 'image/png', 'woff2' => 'font/woff2', 'woff' => 'font/woff', default => null
        };
        if ($type === null) {
            return new Response('', 404);
        }
        return new BinaryFileResponse($path, 200, ['Content-Type' => $type, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-cache']);
    }
}
