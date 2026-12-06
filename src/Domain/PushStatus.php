<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

final readonly class PushStatus
{
    public function __construct(public JsonValue $value)
    {
        foreach (['configured', 'enabled', 'hasCredential'] as $name) {
            $value->get($name)->bool();
        }
        foreach (['endpointUrl','secretStub','lastPushAttemptAt','lastPushAttemptStatus','lastPushAttemptStatusMessage','lastSuccessfulPushAt','lastSuccessfulPushMessage'] as $name) {
            $value->get($name)->nullableString();
        }
        $status = $value->get('lastPushAttemptStatus')->nullableString();
        if ($status !== null && !in_array($status, ['SUCCESS', 'FAILURE'], true)) {
            throw IntegrationError::invalid('push status');
        }
        $value->get('receivingUrl')->string(true);
    }
}
