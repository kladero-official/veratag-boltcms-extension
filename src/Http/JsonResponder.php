<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Http;

use Symfony\Component\HttpFoundation\JsonResponse;
use VeraTag\Bolt\Domain\IntegrationError;
use VeraTag\Bolt\Domain\JsonEncoder;
use VeraTag\Bolt\Domain\JsonValue;

final readonly class JsonResponder
{
    public function __construct(private JsonEncoder $encoder)
    {
    }

    public function response(JsonValue $value, int $status = 200): JsonResponse
    {
        return new JsonResponse($this->encoder->encode($value), $status, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'], true);
    }

    public function error(IntegrationError $error): JsonResponse
    {
        return $this->response(JsonValue::object(['code' => JsonValue::scalar($error->errorCode), 'message' => JsonValue::scalar($error->getMessage()), 'data' => JsonValue::object(['status' => JsonValue::scalar($error->httpStatus)])]), $error->httpStatus);
    }
}
