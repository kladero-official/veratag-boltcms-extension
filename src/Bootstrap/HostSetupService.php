<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Bootstrap;

use DateTimeImmutable;
use VeraTag\Bolt\Domain\IntegrationError;
use VeraTag\Bolt\Domain\JsonValue;
use VeraTag\Bolt\Persistence\MigrationRunner;
use VeraTag\Bolt\Persistence\SettingsRepository;
use VeraTag\Bolt\Settings\SecretCipher;

final readonly class HostSetupService
{
    public function __construct(private MigrationRunner $migrations, private SecretCipher $cipher, private SiteOrigin $origin, private SettingsRepository $settings, private string $storageDirectory, private string $projectDir, private string $publicRoutesConfirmed, private string $cacheConfirmed)
    {
    }

    public function status(): JsonValue
    {
        $schema = $this->migrations->currentVersion() === 1;
        $heartbeat = $schema ? $this->settings->load()->value->get('heartbeat')->nullableString() : null;
        $recent = $heartbeat !== null && (new DateTimeImmutable($heartbeat))->getTimestamp() >= time() - 180;
        $origin = $this->origin->valid();
        $storage = $this->safeStorage() && $this->safeRendererStorage();
        $rows = [
            $this->check('schema', 'Database schema', $schema, 'Run php bin/console veratag:migrate in the Bolt project.'),
            $this->check('secret', 'Credential encryption key', $this->cipher->valid(), 'Set VERATAG_SECRET_KEY in the site environment; keep a secure backup.'),
            $this->check('origin', 'Public site URL', $origin, 'Set the site’s canonical HTTPS URL without a trailing slash.'),
            $this->check('storage', 'Private renderer storage', $storage, 'Grant the PHP and scheduled-command users access to var/veratag.'),
            $this->check('cron', 'Recurring synchronization', $recent, 'Run veratag:tick every minute under the site’s service account.'),
            $this->check('public-routes', 'Public verification and push addresses', $this->publicRoutesConfirmed === '1', 'Forward /.well-known/veratag-verify-*.txt and /veratag/v1/push-api/receive to Bolt and preserve Authorization.', true),
            $this->check('cache', 'Published HTML delivery', $this->cacheConfirmed === '1', 'Bypass full-page cache for published HTML so disclosures are refreshed per visitor.', true),
        ];
        return JsonValue::object(['title' => JsonValue::scalar('Extension setup'), 'checks' => JsonValue::list($rows), 'actionLabel' => JsonValue::scalar('Check extension setup'), 'actionRequired' => JsonValue::scalar(array_any($rows, static fn (JsonValue $row): bool => $row->get('state')->string() !== 'ok'))]);
    }

    public function run(): JsonValue
    {
        // Migration is a separate operator-authorized CLI action.
        if (is_link(dirname($this->storageDirectory)) || is_link($this->storageDirectory)) {
            throw new IntegrationError('veratag_storage_invalid', 'Private storage must not be a symbolic link.', 500);
        }
        if (!is_dir($this->storageDirectory) && !mkdir($this->storageDirectory, 0700, true)) {
            throw new IntegrationError('veratag_storage_invalid', 'Cannot create private storage.', 500);
        }
        $renderers = $this->storageDirectory . '/render-scripts';
        if (!$this->safeStorage() || is_link($renderers)) {
            throw new IntegrationError('veratag_storage_invalid', 'Private storage is unsafe.', 500);
        }
        if (!is_dir($renderers) && !mkdir($renderers, 0700)) {
            throw new IntegrationError('veratag_storage_invalid', 'Cannot create renderer directory.', 500);
        }
        return $this->status();
    }

    private function safeStorage(): bool
    {
        $real = realpath($this->storageDirectory);
        $project = realpath($this->projectDir);
        return $real !== false && $project !== false && $real === $project . '/var/veratag' && !is_link($this->storageDirectory) && is_writable($real);
    }

    private function safeRendererStorage(): bool
    {
        $directory = $this->storageDirectory . '/render-scripts';
        $real = realpath($directory);
        $storage = realpath($this->storageDirectory);
        return $real !== false && $storage !== false && $real === $storage . '/render-scripts'
            && is_dir($directory) && !is_link($directory) && is_readable($directory) && is_writable($directory);
    }

    private function check(string $id, string $label, bool $ok, string $detail, bool $warning = false): JsonValue
    {
        return JsonValue::object(['id' => JsonValue::scalar($id), 'label' => JsonValue::scalar($label), 'state' => JsonValue::scalar($ok ? 'ok' : ($warning ? 'warning' : 'action_required')), 'detail' => JsonValue::scalar($ok ? ($warning ? 'Confirmed by the site operator.' : 'Requirement is satisfied.') : $detail)]);
    }
}
