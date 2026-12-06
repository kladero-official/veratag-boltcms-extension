<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Sync;

use VeraTag\Bolt\Domain\IntegrationError;
use VeraTag\Bolt\Domain\JsonValue;
use VeraTag\Bolt\Persistence\PushLogRepository;
use VeraTag\Bolt\Persistence\RendererRepository;
use VeraTag\Bolt\Persistence\SettingsRepository;
use VeraTag\Bolt\Persistence\SnapshotRepository;
use VeraTag\Bolt\Persistence\TransactionService;
use VeraTag\Bolt\Persistence\WriterLock;
use VeraTag\Bolt\Settings\Settings;

final readonly class ResetService
{
    public function __construct(private WriterLock $lock, private TransactionService $transactions, private PushConfigurationService $push, private SnapshotRepository $snapshots, private SettingsRepository $settings, private PushLogRepository $logs, private RendererRepository $renderers)
    {
    }

    public function disconnect(): JsonValue
    {
        return $this->lock->run(function (): JsonValue {
            $warning = null;
            try {
                $this->push->removeLocked();
            } catch (IntegrationError $error) {
                $warning = $error->getMessage();
            }
            $this->resetLocked();
            return JsonValue::object(['ok' => JsonValue::scalar(true), 'backendRemovalWarning' => JsonValue::scalar($warning)]);
        });
    }

    public function reset(): void
    {
        $this->lock->run(fn () => $this->resetLocked());
    }

    public function resetLocked(): void
    {
        $this->transactions->execute(function (): void {
            $this->snapshots->clear();
            $this->renderers->clearMetadata();
            $this->logs->clear();
            $heartbeat = $this->settings->load()->value->get('heartbeat');
            $this->settings->save(Settings::initial()->with('heartbeat', $heartbeat));
        });
        $this->renderers->collect();
    }
}
