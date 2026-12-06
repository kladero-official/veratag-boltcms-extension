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
use VeraTag\Bolt\Domain\CachedRenderer;
use VeraTag\Bolt\Domain\IntegrationError;
use VeraTag\Bolt\Domain\JsonValue;
use VeraTag\Bolt\Domain\RendererRequirement;
use VeraTag\Bolt\Domain\RendererStatus;
use VeraTag\Bolt\Persistence\RendererRepository;
use VeraTag\Bolt\Persistence\SettingsRepository;
use VeraTag\Bolt\Persistence\WriterLock;
use VeraTag\Bolt\Persistence\TransactionService;
use VeraTag\Bolt\Settings\SecretCipher;

final readonly class RendererService
{
    public function __construct(private RendererRepository $repository, private RendererFileStore $files, private BackendClient $client, private Endpoints $endpoints, private BackendErrorDescriber $errors, private SettingsRepository $settings, private SecretCipher $cipher, private WriterLock $lock, private TransactionService $transactions)
    {
    }

    public function reconcileAll(): JsonValue
    {
        return $this->lock->run(fn (): JsonValue => $this->reconcileLocked());
    }

    public function reconcileLocked(): JsonValue
    {
        $settings = $this->settings->load();
        $hasKey = $settings->key($this->cipher) !== '';
        if (!$hasKey) {
            return JsonValue::object([
                'ok' => JsonValue::scalar(false),
                'message' => JsonValue::scalar('No API key configured.'),
                'statuses' => JsonValue::list([]),
            ]);
        }
        foreach ($this->repository->requirements() as $required) {
            $this->reconcile($required);
        }
        $this->repository->collect();
        $at = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->settings->save($this->settings->load()->with('rendererDue', JsonValue::scalar($at->modify('+2700 seconds')->format(DATE_ATOM))));
        return $this->status();
    }

    public function reconcile(RendererRequirement $required): RendererStatus
    {
        $cached = $this->repository->find($required->fileName);
        if ($cached?->requirement->version === $required->version) {
            $status = new RendererStatus($required, $required->version, true, null, $cached->fetchedAt);
            $this->repository->saveStatus($status);
            return $status;
        }
        $at = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM);
        try {
            $key = $this->settings->load()->key($this->cipher);
            $response = $this->client->request(new BackendRequest(HttpMethod::Get, $this->endpoints->renderer($required->version), $key));
            if (!$response->ok()) {
                throw $this->errors->describe($response);
            }
            $entry = new CachedRenderer($required, hash('sha256', $response->body), $response->body, $at);
            $this->files->write($entry);
            $this->transactions->execute(function () use ($entry): void {
                $this->repository->save($entry);
            });
            $status = new RendererStatus($required, $required->version, true, null, $at);
        } catch (IntegrationError $error) {
            $status = new RendererStatus($required, $cached?->requirement->version, false, $error->getMessage(), $at);
        }
        $this->repository->saveStatus($status);
        return $status;
    }

    public function status(): JsonValue
    {
        $ok = true;
        $statuses = [];
        foreach ($this->repository->requirements() as $requirement) {
            $status = $this->repository->status($requirement);
            $ok = $ok && $status->ok;
            $statuses[] = $status->json();
        }
        return JsonValue::object(['ok' => JsonValue::scalar($ok), 'message' => JsonValue::scalar($statuses === [] ? 'No render scripts are currently required.' : ($ok ? 'All required renderers are available.' : 'Some required renderers are unavailable.')), 'statuses' => JsonValue::list($statuses)]);
    }
}
