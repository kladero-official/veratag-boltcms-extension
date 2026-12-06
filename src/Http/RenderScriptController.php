<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Http;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use VeraTag\Bolt\Persistence\RendererRepository;
use VeraTag\Bolt\Persistence\MigrationRunner;

final readonly class RenderScriptController
{
    public function __construct(private RendererRepository $repository, private MigrationRunner $migration)
    {
    }

    public function serve(Request $request, string $filename): Response
    {
        $version = $request->query->get('v');
        $headers = ['Content-Type' => 'application/javascript', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-store'];
        if ($this->migration->currentVersion() !== 1 || !is_string($version) || !array_any($this->repository->requirements(), static fn ($required): bool => $required->fileName === $filename && $required->version === $version)) {
            return new Response('', 404, $headers);
        }
        $cached = $this->repository->find($filename);
        if ($cached?->requirement->version !== $version) {
            return new Response('', 404, $headers);
        }
        return new Response($cached->bytes, 200, $headers);
    }
}
