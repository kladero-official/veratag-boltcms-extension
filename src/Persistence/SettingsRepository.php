<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Persistence;

use Doctrine\DBAL\Connection;
use VeraTag\Bolt\Domain\JsonDecoder;
use VeraTag\Bolt\Domain\JsonEncoder;
use VeraTag\Bolt\Settings\Settings;

final readonly class SettingsRepository
{
    public function __construct(private Connection $connection, private JsonDecoder $decoder, private JsonEncoder $encoder)
    {
    }

    public function load(): Settings
    {
        $row = $this->connection->fetchAssociative('SELECT payload FROM veratag_settings WHERE id = ?', [1]);
        return $row === false ? Settings::initial() : new Settings($this->decoder->decode((new Row($row))->text('payload')));
    }

    public function save(Settings $settings): void
    {
        $payload = $this->encoder->encode($settings->value);
        $row = $this->connection->fetchAssociative('SELECT id FROM veratag_settings WHERE id = ?', [1]);
        if ($row === false) {
            $this->connection->insert('veratag_settings', ['id' => 1, 'payload' => $payload]);
        } else {
            $this->connection->update('veratag_settings', ['payload' => $payload], ['id' => 1]);
        }
    }
}
