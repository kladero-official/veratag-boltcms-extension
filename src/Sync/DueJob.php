<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Sync;

use DateTimeImmutable;
use VeraTag\Bolt\Domain\JsonValue;
use VeraTag\Bolt\Persistence\SettingsRepository;
use VeraTag\Bolt\Persistence\WriterLock;

final readonly class DueJob
{
    public function __construct(private WriterLock $lock, private SettingsRepository $settings, private PullService $pull, private RendererService $renderers)
    {
    }

    public function tick(DateTimeImmutable $now): string
    {
        return $this->lock->run(function () use ($now): string {
            $settings = $this->settings->load();
            $this->settings->save($settings->with('heartbeat', JsonValue::scalar($now->format(DATE_ATOM))));
            $canPull = $settings->value->get('key')->string() !== '';
            if (!$canPull) {
                return 'no-key';
            }
            $pullFailed = false;
            $due = $settings->value->get('due')->nullableString();
            if ($due === null || new DateTimeImmutable($due) <= $now) {
                if ($this->pull->runLocked()->ok) {
                    return 'pulled';
                }
                $pullFailed = true;
            }
            $rendererDue = $this->settings->load()->value->get('rendererDue')->nullableString();
            if ($rendererDue === null || new DateTimeImmutable($rendererDue) <= $now) {
                $this->renderers->reconcileLocked();
                return $pullFailed ? 'pull-failed' : 'renderers-reconciled';
            }
            return $pullFailed ? 'pull-failed' : 'not-due';
        });
    }
}
