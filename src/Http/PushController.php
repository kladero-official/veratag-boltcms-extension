<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Http;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use VeraTag\Bolt\Domain\IntegrationError;
use VeraTag\Bolt\Persistence\MigrationRunner;
use VeraTag\Bolt\Sync\PushService;

final readonly class PushController
{
    public function __construct(private PushService $push, private JsonResponder $json, private MigrationRunner $migration)
    {
    }

    public function receive(Request $request): JsonResponse
    {
        try {
            if ($this->migration->currentVersion() !== 1) {
                throw new IntegrationError('veratag_push_api_disabled', 'Push API receiving is disabled.', 403);
            }
            $result = $this->push->receive($request->headers->get('Authorization') ?? '', $request->getContent());
            return $this->json->response($result->json(), $result->httpStatus);
        } catch (IntegrationError $error) {
            return $this->json->error($error);
        }
    }
}
