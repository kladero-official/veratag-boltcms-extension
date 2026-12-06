<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Settings;

use VeraTag\Bolt\Domain\SettingsUpdate;
use VeraTag\Bolt\Domain\JsonValue;
use VeraTag\Bolt\Persistence\SettingsRepository;
use VeraTag\Bolt\Persistence\WriterLock;
use VeraTag\Bolt\Sync\PullService;

final readonly class SettingsService
{
    public function __construct(private SettingsRepository $settings, private SecretCipher $cipher, private WriterLock $lock, private PullService $pull)
    {
    }

    public function update(SettingsUpdate $update): void
    {
        $this->lock->run(function () use ($update): void {
            $settings = $this->settings->load();
            $keyChanged = $update->apiKey !== null && $update->apiKey !== $settings->key($this->cipher);
            $refresh = $keyChanged;
            if ($keyChanged) {
                $settings = $settings->with('key', JsonValue::scalar($update->apiKey === '' ? '' : $this->cipher->encrypt($update->apiKey)));
            }
            $this->settings->save($settings);
            if ($refresh) {
                $this->pull->runLocked();
            }
        });
    }
}
