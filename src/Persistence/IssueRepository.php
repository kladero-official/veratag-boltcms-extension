<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Persistence;

use Doctrine\DBAL\Connection;
use VeraTag\Bolt\Domain\ContentItem;
use VeraTag\Bolt\Domain\Snapshot;
use VeraTag\Bolt\Domain\Issue;
use VeraTag\Bolt\Domain\JsonDecoder;
use VeraTag\Bolt\Domain\JsonEncoder;
use VeraTag\Bolt\Domain\JsonValue;

final readonly class IssueRepository
{
    public function __construct(private Connection $connection, private JsonEncoder $encoder, private JsonDecoder $decoder)
    {
    }

    /** @return list<Issue> */
    public function aggregate(ContentItem $item, Snapshot $snapshot): array
    {
        $issues = $item->issues;
        $configuration = $item->configurationRef === null ? null : ($snapshot->configurations[$item->configurationRef] ?? null);
        if ($configuration !== null) {
            array_push($issues, ...$configuration->issues);
            foreach ($configuration->placementRefs as $ref) {
                $placement = $snapshot->placements[$ref] ?? null;
                if ($placement !== null) {
                    array_push($issues, ...$placement->issues);
                }
            }
            $templateRefs = [];
            foreach ($configuration->slots as $translations) {
                foreach ($translations as $slot) {
                    if ($slot->templateRef !== null) {
                        $templateRefs[$slot->templateRef] = true;
                    }
                }
            }
            foreach (array_keys($templateRefs) as $ref) {
                $template = $snapshot->templates[$ref] ?? null;
                if ($template !== null) {
                    array_push($issues, ...$template->issues);
                }
            }
        }
        return $issues;
    }

    public function reconcile(int $id, ContentItem $item, Snapshot $snapshot): void
    {
        $payloads = array_map(fn (Issue $issue): string => $this->encoder->encode($issue->json), $this->aggregate($item, $snapshot));
        $existing = [];
        foreach ($this->connection->fetchAllAssociative('SELECT payload FROM veratag_content_item_issues WHERE content_item_id = ? ORDER BY id', [$id]) as $data) {
            $existing[] = (new Row($data))->text('payload');
        }
        if ($existing === $payloads) {
            return;
        }
        $this->connection->delete('veratag_content_item_issues', ['content_item_id' => $id]);
        foreach ($payloads as $payload) {
            $this->connection->insert('veratag_content_item_issues', ['content_item_id' => $id, 'payload' => $payload]);
        }
    }

    /** @return list<JsonValue> */
    public function forContent(int $id): array
    {
        $issues = [];
        foreach ($this->connection->fetchAllAssociative('SELECT id, payload FROM veratag_content_item_issues WHERE content_item_id = ? ORDER BY id', [$id]) as $data) {
            $row = new Row($data);
            $value = $this->decoder->decode($row->text('payload'))->with('id', JsonValue::scalar($row->integer('id')));
            $this->decoder->issues(JsonValue::list([$value]));
            $issues[] = $value;
        }
        return $issues;
    }
}
