<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Sync;

use DateTimeImmutable;
use DateTimeZone;
use VeraTag\Bolt\Backend\BackendClient;
use VeraTag\Bolt\Backend\BackendErrorDescriber;
use VeraTag\Bolt\Backend\BackendRequest;
use VeraTag\Bolt\Backend\Endpoints;
use VeraTag\Bolt\Backend\HttpMethod;
use VeraTag\Bolt\Domain\IntegrationError;
use VeraTag\Bolt\Domain\JsonDecoder;
use VeraTag\Bolt\Domain\JsonValue;
use VeraTag\Bolt\Persistence\SettingsRepository;
use VeraTag\Bolt\Persistence\SnapshotRepository;
use VeraTag\Bolt\Persistence\TransactionService;
use VeraTag\Bolt\Persistence\WriterLock;
use VeraTag\Bolt\Settings\SecretCipher;

final readonly class PullService
{
    public function __construct(private BackendClient $client, private BackendErrorDescriber $errors, private Endpoints $endpoints, private JsonDecoder $decoder, private SettingsRepository $settings, private SnapshotRepository $snapshots, private TransactionService $transactions, private WriterLock $lock, private SecretCipher $cipher, private RendererService $renderers)
    {
    }

    public function run(): PullResult
    {
        return $this->lock->run(fn (): PullResult => $this->runLocked());
    }

    public function runLocked(): PullResult
    {
        $settings = $this->settings->load();
        $key = $settings->key($this->cipher);
        $code = 0;
        $batch = null;
        $count = null;
        $source = 'local-plugin';
        $ok = false;
        try {
            $response = $this->client->request(new BackendRequest(HttpMethod::Get, $this->endpoints->pull(), $key));
            $code = $response->status;
            if (!$response->ok()) {
                throw $this->errors->describe($response);
            }
            $source = 'remote-backend-response';
            $snapshot = $this->decoder->decodeSnapshot($response->body);
            $snapshot->rendererRequirements();
            $source = 'local-plugin';
            $at = new DateTimeImmutable('now', new DateTimeZone('UTC'));
            $batch = $this->transactions->execute(function () use ($snapshot, $at, $settings): int {
                $batch = $this->snapshots->replace($snapshot, $at);
                $this->settings->save($settings->with('connected', JsonValue::scalar(true)));
                return $batch;
            });
            $count = $snapshot->count();
            $ok = true;
            $source = 'remote-backend-response';
            $message = 'Synchronization completed.';
        } catch (IntegrationError $error) {
            if ($source !== 'remote-backend-response') {
                $source = $error->source;
            }
            $message = $error->getMessage();
        }
        $at = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $attempt = JsonValue::object(['httpResponseCode' => JsonValue::scalar($code), 'httpStatusText' => JsonValue::scalar($code === 200 ? 'OK' : ($code === 0 ? '' : 'HTTP ' . $code)), 'message' => JsonValue::scalar($message), 'ok' => JsonValue::scalar($ok), 'receivedDisclosureEntryCount' => JsonValue::scalar($count), 'statusSource' => JsonValue::scalar($source), 'updated_at' => JsonValue::scalar($at->format(DATE_ATOM))]);
        $this->settings->save($this->settings->load()->with('attempt', $attempt)->with('due', JsonValue::scalar($at->modify('+2700 seconds')->format(DATE_ATOM))));
        if ($ok) {
            $this->renderers->reconcileLocked();
        }
        return new PullResult($batch, $ok, $message, $this->status());
    }

    public function status(): JsonValue
    {
        $settings = $this->settings->load()->value;
        $attempt = $settings->get('attempt');
        return $this->snapshots->metadata()->without('batchId')->with('entryCount', $attempt->get('receivedDisclosureEntryCount'))->with('lastPullSynchronizationStatus', $attempt)->with('nextPullSynchronizationAt', $settings->get('due'));
    }
}
