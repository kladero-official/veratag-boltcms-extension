<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Backend;

use VeraTag\Bolt\Domain\IntegrationError;
use VeraTag\Bolt\Domain\JsonDecoder;

final readonly class BackendErrorDescriber
{
    public function __construct(private JsonDecoder $decoder)
    {
    }

    public function describe(BackendResponse $response): IntegrationError
    {
        if ($response->transportError !== null) {
            return new IntegrationError('veratag_transport_failure', $response->transportError, 502, 'remote-http-protocol');
        }
        if ($response->status < 400) {
            return new IntegrationError('veratag_remote_protocol', 'Unexpected backend HTTP status ' . $response->status . '.', 502, 'remote-http-protocol');
        }
        // Preserve only documented codes; arbitrary remote text may include credentials.
        try {
            $body = $this->decoder->decode($response->body);
            $status = $body->get('status')->string(true);
            // A status code alone is sufficient for a compatibility decision.
        } catch (IntegrationError) {
            return new IntegrationError('veratag_remote_protocol', 'Malformed backend error response (HTTP ' . $response->status . ').', $response->status < 600 ? $response->status : 502, 'remote-http-protocol');
        }
        $message = match ($status) {
            'CMS_PLUGIN_UPDATE_REQUIRED' => 'This extension version is no longer supported. Please update.',
            'CMS_PLUGIN_DISABLED' => 'This integration is currently disabled on the vera[tag] platform.',
            default => 'Backend rejected the request (HTTP ' . $response->status . ').',
        };
        return new IntegrationError(
            in_array($status, ['CMS_PLUGIN_UPDATE_REQUIRED', 'CMS_PLUGIN_DISABLED'], true) ? $status : 'veratag_backend_rejected',
            $message,
            $response->status < 600 ? $response->status : 502,
            'remote-http-protocol',
        );
    }
}
