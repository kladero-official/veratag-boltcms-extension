<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Persistence;

use Doctrine\DBAL\Connection;
use VeraTag\Bolt\Domain\CachedRenderer;
use VeraTag\Bolt\Domain\RendererRequirement;
use VeraTag\Bolt\Domain\RendererStatus;
use VeraTag\Bolt\Sync\RendererFileStore;

final readonly class RendererRepository
{
    public function __construct(private Connection $connection, private SnapshotRepository $snapshots, private RendererFileStore $files)
    {
    }

    /** @return list<RendererRequirement> */
    public function requirements(): array
    {
        return $this->snapshots->rendererRequirements();
    }

    public function find(string $fileName): ?CachedRenderer
    {
        $data = $this->connection->fetchAssociative('SELECT filename, version, digest, fetched_at FROM veratag_render_scripts WHERE filename = ?', [$fileName]);
        if ($data === false) {
            return null;
        }
        $row = new Row($data);
        return $this->files->read(new RendererRequirement($row->text('filename'), $row->text('version')), $row->text('digest'), $row->text('fetched_at'));
    }

    public function save(CachedRenderer $entry): void
    {
        $filename = $entry->requirement->fileName;
        $data = ['version' => $entry->requirement->version, 'digest' => $entry->digest, 'fetched_at' => $entry->fetchedAt];
        $existing = $this->connection->fetchOne('SELECT filename FROM veratag_render_scripts WHERE filename = ?', [$filename]);
        if ($existing === false) {
            $this->connection->insert('veratag_render_scripts', ['filename' => $filename] + $data);
        } else {
            $this->connection->update('veratag_render_scripts', $data, ['filename' => $filename]);
        }
    }

    public function saveStatus(RendererStatus $status): void
    {
        $key = ['filename' => $status->requirement->fileName, 'version' => $status->requirement->version];
        $data = ['ok' => (int) $status->ok, 'message' => $status->message, 'fetched_at' => $status->at];
        $old = $this->connection->fetchOne('SELECT filename FROM veratag_render_script_fetch_statuses WHERE filename = ? AND version = ?', array_values($key));
        if ($old === false) {
            $this->connection->insert('veratag_render_script_fetch_statuses', $key + $data);
        } else {
            $this->connection->update('veratag_render_script_fetch_statuses', $data, $key);
        }
    }

    public function status(RendererRequirement $required): RendererStatus
    {
        $cached = $this->find($required->fileName);
        $data = $this->connection->fetchAssociative('SELECT ok, message, fetched_at FROM veratag_render_script_fetch_statuses WHERE filename = ? AND version = ?', [$required->fileName, $required->version]);
        $current = $cached?->requirement->version === $required->version;
        if ($data === false) {
            return new RendererStatus($required, $cached?->requirement->version, $current, $current ? null : 'Required renderer is not available.', $cached?->fetchedAt);
        }
        $row = new Row($data);
        return new RendererStatus($required, $cached?->requirement->version, $current && $row->nullableBoolean('ok') === true, $current ? $row->nullableText('message') : ($row->nullableText('message') ?? 'Required renderer is not available.'), $row->text('fetched_at'));
    }

    public function clearMetadata(): void
    {
        $this->connection->executeStatement('DELETE FROM veratag_render_script_fetch_statuses');
        $this->connection->executeStatement('DELETE FROM veratag_render_scripts');
    }

    public function collect(): void
    {
        $required = [];
        foreach ($this->requirements() as $item) {
            $required[$item->fileName] = $item->version;
        }
        $retained = [];
        foreach ($this->connection->fetchAllAssociative('SELECT filename, version, digest FROM veratag_render_scripts') as $data) {
            $row = new Row($data);
            $name = $row->text('filename');
            if (!isset($required[$name])) {
                $this->connection->delete('veratag_render_scripts', ['filename' => $name]);
                continue;
            }
            $retained[] = $this->files->name(new RendererRequirement($name, $row->text('version')), $row->text('digest'));
        }
        foreach ($this->connection->fetchAllAssociative('SELECT filename, version FROM veratag_render_script_fetch_statuses') as $data) {
            $row = new Row($data);
            $name = $row->text('filename');
            $version = $row->text('version');
            if (($required[$name] ?? null) !== $version) {
                $this->connection->delete('veratag_render_script_fetch_statuses', ['filename' => $name, 'version' => $version]);
            }
        }
        $this->files->collect($retained);
    }
}
