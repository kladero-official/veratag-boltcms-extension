<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Http;

use Symfony\Component\HttpFoundation\Response;
use VeraTag\Bolt\Persistence\SettingsRepository;
use VeraTag\Bolt\Persistence\MigrationRunner;

final readonly class VerificationController
{
    public function __construct(private SettingsRepository $settings, private MigrationRunner $migration)
    {
    }

    public function serve(string $token): Response
    {
        $headers = ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff'];
        if ($this->migration->currentVersion() !== 1 || preg_match('/\A[A-Za-z0-9_-]+\z/D', $token) !== 1 || $this->settings->load()->value->get('verificationToken')->string() !== $token) {
            return new Response('', 404, $headers);
        }
        return new Response($token, 200, $headers);
    }
}
