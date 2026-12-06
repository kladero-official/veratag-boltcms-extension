<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Backend;

use VeraTag\Bolt\Domain\JsonValue;
use VeraTag\Bolt\Persistence\SettingsRepository;
use VeraTag\Bolt\Settings\SecretCipher;

final readonly class CompatibilityService
{
    public function __construct(private BackendClient $client, private Endpoints $endpoints, private BackendErrorDescriber $errors, private SettingsRepository $settings, private SecretCipher $cipher)
    {
    }

    public function check(): JsonValue
    {
        $key = $this->settings->load()->key($this->cipher);
        $status = 'ok';
        $message = null;
        if ($key !== '') {
            $response = $this->client->request(new BackendRequest(HttpMethod::Get, $this->endpoints->push(), $key));
            if (!$response->ok()) {
                $error = $this->errors->describe($response);
                $status = match ($error->errorCode) {
                    'CMS_PLUGIN_UPDATE_REQUIRED' => 'update_required', 'CMS_PLUGIN_DISABLED' => 'disabled', default => 'ok'
                };
                $message = $status === 'ok' ? null : $error->getMessage();
            }
        }
        return JsonValue::object(['status' => JsonValue::scalar($status), 'message' => JsonValue::scalar($message)]);
    }
}
