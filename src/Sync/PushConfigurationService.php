<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Sync;

use VeraTag\Bolt\Backend\BackendClient;
use VeraTag\Bolt\Backend\BackendErrorDescriber;
use VeraTag\Bolt\Backend\BackendRequest;
use VeraTag\Bolt\Backend\Endpoints;
use VeraTag\Bolt\Backend\HttpMethod;
use VeraTag\Bolt\Bootstrap\SiteOrigin;
use VeraTag\Bolt\Domain\IntegrationError;
use VeraTag\Bolt\Domain\JsonDecoder;
use VeraTag\Bolt\Domain\JsonValue;
use VeraTag\Bolt\Domain\PushStatus;
use VeraTag\Bolt\Persistence\SettingsRepository;
use VeraTag\Bolt\Persistence\WriterLock;
use VeraTag\Bolt\Settings\SecretCipher;

final readonly class PushConfigurationService
{
    public function __construct(private BackendClient $client, private BackendErrorDescriber $errors, private Endpoints $endpoints, private JsonDecoder $decoder, private SettingsRepository $settings, private SecretCipher $cipher, private WriterLock $lock, private SiteOrigin $origin)
    {
    }

    public function receivingUrl(): string
    {
        return $this->origin->url() . '/veratag/v1/push-api/receive';
    }

    public function status(): PushStatus
    {
        $settings = $this->settings->load();
        $key = $settings->key($this->cipher);
        if ($key === '') {
            return $this->initial();
        }
        return $this->remote(HttpMethod::Get, $this->endpoints->push(), $key);
    }

    private function initial(): PushStatus
    {
        return new PushStatus(JsonValue::object(['configured' => JsonValue::scalar(false), 'enabled' => JsonValue::scalar(false), 'hasCredential' => JsonValue::scalar(false), 'endpointUrl' => JsonValue::scalar(null), 'secretStub' => JsonValue::scalar(null), 'lastPushAttemptAt' => JsonValue::scalar(null), 'lastPushAttemptStatus' => JsonValue::scalar(null), 'lastPushAttemptStatusMessage' => JsonValue::scalar(null), 'lastSuccessfulPushAt' => JsonValue::scalar(null), 'lastSuccessfulPushMessage' => JsonValue::scalar(null), 'receivingUrl' => JsonValue::scalar($this->receivingUrl())]));
    }

    public function configure(): PushStatus
    {
        return $this->lock->run(function (): PushStatus {
            $settings = $this->settings->load();
            $secret = bin2hex(random_bytes(32));
            $status = $this->remote(HttpMethod::Put, $this->endpoints->push(), $settings->key($this->cipher), JsonValue::object(['endpointUrl' => JsonValue::scalar($this->receivingUrl()), 'secret' => JsonValue::scalar($secret)]));
            if (!$status->value->get('configured')->bool() || !$status->value->get('hasCredential')->bool()) {
                throw IntegrationError::invalid('push configuration response');
            }
            $this->settings->save($settings->with('pushSecret', JsonValue::scalar($this->cipher->encrypt($secret)))->with('pushEnabled', $status->value->get('enabled')));
            return $status;
        });
    }

    public function setEnabled(bool $enabled): PushStatus
    {
        return $this->lock->run(function () use ($enabled): PushStatus {
            $settings = $this->settings->load();
            if ($settings->pushSecret($this->cipher) === '') {
                throw new IntegrationError('veratag_push_not_configured', 'Configure the push receiver first.');
            }
            $status = $this->remote(HttpMethod::Patch, $this->endpoints->pushEnabled(), $settings->key($this->cipher), JsonValue::object(['enabled' => JsonValue::scalar($enabled)]));
            $this->settings->save($settings->with('pushEnabled', $status->value->get('enabled')));
            return $status;
        });
    }

    public function remove(): PushStatus
    {
        return $this->lock->run(fn (): PushStatus => $this->removeLocked());
    }

    public function removeLocked(): PushStatus
    {
        $settings = $this->settings->load();
        $key = $settings->key($this->cipher);
        $status = $key === '' ? $this->initial() : $this->remote(HttpMethod::Delete, $this->endpoints->push(), $key);
        if ($status->value->get('configured')->bool()) {
            throw IntegrationError::invalid('push removal response');
        }
        $this->settings->save($settings->with('pushSecret', JsonValue::scalar(''))->with('pushEnabled', JsonValue::scalar(false)));
        return $status;
    }

    private function remote(HttpMethod $method, string $endpoint, string $key, ?JsonValue $body = null): PushStatus
    {
        $response = $this->client->request(new BackendRequest($method, $endpoint, $key, $body));
        if (!$response->ok()) {
            throw $this->errors->describe($response);
        }
        if ($method === HttpMethod::Delete && trim($response->body) === '') {
            return $this->initial();
        }
        return new PushStatus($this->decoder->decode($response->body)->with('receivingUrl', JsonValue::scalar($this->receivingUrl())));
    }
}
