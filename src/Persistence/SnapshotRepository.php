<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Persistence;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use VeraTag\Bolt\Domain\JsonDecoder;
use VeraTag\Bolt\Domain\JsonEncoder;
use VeraTag\Bolt\Domain\JsonValue;
use VeraTag\Bolt\Domain\Snapshot;
use VeraTag\Bolt\Domain\IntegrationError;

final readonly class SnapshotRepository
{
    public function __construct(private Connection $connection, private DictionaryRepository $dictionaries, private IssueRepository $issues, private JsonDecoder $decoder, private JsonEncoder $encoder)
    {
    }

    public function load(): ?Snapshot
    {
        $value = $this->readSnapshot(false);
        return $value === null ? null : $this->decoder->snapshot($value);
    }

    public function loadForServing(LoggerInterface $logger): ?Snapshot
    {
        $value = $this->readSnapshot(false, $logger);
        return $value === null ? null : $this->decoder->snapshot($value);
    }

    /** @return list<\VeraTag\Bolt\Domain\RendererRequirement> */
    public function rendererRequirements(): array
    {
        $placements = [];
        foreach ($this->dictionaries->placements()->members() as $entry) {
            $placements[] = $this->decoder->placement($entry);
        }
        return Snapshot::requirementsForPlacements($placements);
    }

    public function loadRaw(): ?JsonValue
    {
        $value = $this->readSnapshot(true);
        if ($value === null) {
            return null;
        }
        $snapshot = $this->decoder->snapshot($value);
        return $snapshot->json->with('channelDetails', $snapshot->channel->json
            ->without('visitorPreferredDisclosureLanguageMode')
            ->without('visitorFallbackDisclosureLanguageBcp47')
            ->with('pushApiStatus', JsonValue::scalar(null)));
    }

    private function readSnapshot(bool $aggregateIssues, ?LoggerInterface $logger = null): ?JsonValue
    {
        $batch = $this->connection->fetchAssociative('SELECT id, channel_json FROM veratag_batches ORDER BY id DESC LIMIT 1');
        if ($batch === false) {
            return null;
        }
        $b = new Row($batch);
        $pages = [];
        foreach ($this->connection->fetchAllAssociative('SELECT id, page_url FROM veratag_pages WHERE batch_id = ? ORDER BY id', [$b->integer('id')]) as $data) {
            $page = new Row($data);
            $content = [];
            foreach ($this->connection->fetchAllAssociative('SELECT id, content_id, content_type, html_tag, display_json, disclosed, disclosure_type, configuration_ref, issues_json FROM veratag_content_items WHERE page_id = ? ORDER BY id', [$page->integer('id')]) as $entry) {
                try {
                    $item = $this->readContent(new Row($entry), $aggregateIssues);
                    if ($logger !== null) {
                        $this->decoder->content($item);
                    }
                    $content[] = $item;
                } catch (IntegrationError $error) {
                    if ($logger === null) {
                        throw $error;
                    }
                    // A corrupt stored content item must not prevent valid siblings from being served.
                    $logger->warning('Invalid stored disclosure content excluded.', ['code' => $error->errorCode]);
                }
            }
            $pages[] = JsonValue::object(['pageUrl' => JsonValue::scalar($page->text('page_url')), 'content' => JsonValue::list($content)]);
        }
        return JsonValue::object(['channelDetails' => $this->decoder->decode($b->text('channel_json')), 'configurations' => $this->dictionaries->configurations(), 'placements' => $this->dictionaries->placements(), 'textTemplates' => $this->dictionaries->templates(), 'pages' => JsonValue::list($pages)]);
    }

    private function readContent(Row $row, bool $aggregateIssues): JsonValue
    {
        return JsonValue::object([
            'contentId' => JsonValue::scalar($row->text('content_id')),
            'contentType' => JsonValue::scalar($row->text('content_type')),
            'contentHtmlTag' => JsonValue::scalar($row->text('html_tag')),
            'contentDisplay' => $this->decoder->decode($row->text('display_json')),
            'shouldBeDisclosed' => JsonValue::scalar($row->nullableText('configuration_ref') === null ? null : $row->nullableBoolean('disclosed')),
            'disclosureType' => JsonValue::scalar($row->nullableText('disclosure_type')),
            'configurationRef' => JsonValue::scalar($row->nullableText('configuration_ref')),
            'issues' => $aggregateIssues ? JsonValue::list($this->issues->forContent($row->integer('id'))) : $this->decoder->decode($row->text('issues_json')),
        ]);
    }

    public function replace(Snapshot $snapshot, DateTimeImmutable $at): int
    {
        $this->connection->executeStatement('DELETE FROM veratag_content_item_issues');
        $this->connection->executeStatement('DELETE FROM veratag_content_items');
        $this->connection->executeStatement('DELETE FROM veratag_pages');
        $this->connection->executeStatement('DELETE FROM veratag_batches');
        $this->connection->insert('veratag_batches', ['fetched_at' => $at->format(DATE_ATOM), 'content_count' => $snapshot->count(), 'channel_json' => $this->encoder->encode($snapshot->channel->json)]);
        $batch = $this->id();
        $this->write($snapshot, $batch);
        return $batch;
    }

    public function update(Snapshot $snapshot): void
    {
        $batch = $this->connection->fetchAssociative('SELECT id FROM veratag_batches ORDER BY id DESC LIMIT 1');
        if ($batch === false) {
            throw new IntegrationError('veratag_no_snapshot', 'Synchronize before applying incremental changes.', 409);
        }
        $id = (new Row($batch))->integer('id');
        $this->connection->update('veratag_batches', ['content_count' => $snapshot->count(), 'channel_json' => $this->encoder->encode($snapshot->channel->json)], ['id' => $id]);
        $this->write($snapshot, $id);
    }

    private function write(Snapshot $snapshot, int $batch): void
    {
        foreach ($snapshot->configurations as $ref => $value) {
            $this->dictionaries->upsertConfiguration($ref, $value);
        }
        foreach ($snapshot->placements as $ref => $value) {
            $this->dictionaries->upsertPlacement($ref, $value);
        }
        foreach ($snapshot->templates as $ref => $value) {
            $this->dictionaries->upsertTemplate($ref, $value);
        }
        $this->dictionaries->retain($snapshot->configurations, $snapshot->placements, $snapshot->templates);
        $pageIds = [];
        $contentIds = [];
        foreach ($snapshot->pages as $page) {
            $hash = hash('sha256', $page->url);
            $existing = $this->connection->fetchAssociative('SELECT id, page_url FROM veratag_pages WHERE url_hash = ?', [$hash]);
            if ($existing === false) {
                $this->connection->insert('veratag_pages', ['batch_id' => $batch, 'page_url' => $page->url, 'url_hash' => $hash]);
                $pageId = $this->id();
            } else {
                $row = new Row($existing);
                if ($row->text('page_url') !== $page->url) {
                    throw IntegrationError::invalid('page hash collision');
                }
                $pageId = $row->integer('id');
            }
            $pageIds[$pageId] = true;
            foreach ($page->content as $item) {
                $contentHash = hash('sha256', $item->contentId);
                $old = $this->connection->fetchAssociative('SELECT id, content_id FROM veratag_content_items WHERE page_id = ? AND content_hash = ?', [$pageId, $contentHash]);
                $record = ['page_id' => $pageId, 'content_id' => $item->contentId, 'content_hash' => $contentHash, 'content_type' => $item->contentType, 'html_tag' => $item->htmlTag, 'display_json' => $this->encoder->encode($item->display), 'disclosed' => $item->disclosed === null ? null : (int) $item->disclosed, 'disclosure_type' => $item->disclosureType, 'configuration_ref' => $item->configurationRef, 'issues_json' => $this->encoder->encode($item->json->get('issues'))];
                if ($old === false) {
                    $this->connection->insert('veratag_content_items', $record);
                    $id = $this->id();
                } else {
                    $row = new Row($old);
                    if ($row->text('content_id') !== $item->contentId) {
                        throw IntegrationError::invalid('content hash collision');
                    }
                    $id = $row->integer('id');
                    $this->connection->update('veratag_content_items', $record, ['id' => $id]);
                }
                $contentIds[$id] = true;
                $this->issues->reconcile($id, $item, $snapshot);
            }
        }
        foreach ($this->connection->fetchAllAssociative('SELECT id FROM veratag_content_items') as $row) {
            $id = (new Row($row))->integer('id');
            if (!isset($contentIds[$id])) {
                $this->connection->delete('veratag_content_item_issues', ['content_item_id' => $id]);
                $this->connection->delete('veratag_content_items', ['id' => $id]);
            }
        }
        foreach ($this->connection->fetchAllAssociative('SELECT id FROM veratag_pages') as $row) {
            $id = (new Row($row))->integer('id');
            if (!isset($pageIds[$id])) {
                $this->connection->delete('veratag_pages', ['id' => $id]);
            }
        }
    }

    private function id(): int
    {
        $id = $this->connection->lastInsertId();
        return (new Row(['id' => $id]))->integer('id');
    }

    public function metadata(): JsonValue
    {
        $row = $this->connection->fetchAssociative('SELECT id, fetched_at, content_count FROM veratag_batches ORDER BY id DESC LIMIT 1');
        if ($row === false) {
            return JsonValue::object(['batchId' => JsonValue::scalar(null), 'storedContentCount' => JsonValue::scalar(0), 'storedContentSynchronizedAt' => JsonValue::scalar(null)]);
        }
        $r = new Row($row);
        return JsonValue::object(['batchId' => JsonValue::scalar($r->integer('id')), 'storedContentCount' => JsonValue::scalar($r->integer('content_count')), 'storedContentSynchronizedAt' => JsonValue::scalar($r->text('fetched_at'))]);
    }

    public function clear(): void
    {
        foreach (['veratag_content_item_issues','veratag_content_items','veratag_pages','veratag_batches','veratag_configurations','veratag_placements','veratag_text_templates'] as $table) {
            $this->connection->executeStatement('DELETE FROM ' . $table);
        }
    }
}
