<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Persistence;

use Doctrine\DBAL\Connection;
use VeraTag\Bolt\Domain\ContentQuery;
use VeraTag\Bolt\Domain\ContentSort;
use VeraTag\Bolt\Domain\SortDirection;
use VeraTag\Bolt\Domain\JsonDecoder;
use VeraTag\Bolt\Domain\JsonKind;
use VeraTag\Bolt\Domain\JsonValue;
use VeraTag\Bolt\Domain\PageResult;

final readonly class ContentRepository
{
    public function __construct(private Connection $connection, private JsonDecoder $decoder, private IssueRepository $issues)
    {
    }

    public function findPage(ContentQuery $query): PageResult
    {
        $entries = [];
        $rows = $this->connection->fetchAllAssociative('SELECT ci.id, ci.content_id, ci.content_type, ci.html_tag, ci.display_json, ci.disclosed, ci.disclosure_type, ci.configuration_ref, p.page_url, c.name AS configuration_name FROM veratag_content_items ci JOIN veratag_pages p ON ci.page_id = p.id LEFT JOIN veratag_configurations c ON ci.configuration_ref = c.ref ORDER BY ci.id');
        foreach ($rows as $data) {
            $row = new Row($data);
            $id = $row->integer('id');
            $contentId = $row->text('content_id');
            $type = $row->text('content_type');
            $disclosure = $row->nullableText('disclosure_type');
            $url = $row->text('page_url');
            $disclosureFlag = $row->nullableBoolean('disclosed');
            $disclosed = $disclosureFlag === true;
            $configurationRef = $row->nullableText('configuration_ref');
            if (($query->types !== [] && !in_array($type, $query->types, true)) || ($query->disclosures !== [] && !in_array($disclosure, $query->disclosures, true)) || ($query->urls !== [] && !in_array($url, $query->urls, true)) || ($query->disclosed !== null && $query->disclosed !== $disclosed)) {
                continue;
            }
            $display = $this->decoder->decode($row->text('display_json'));
            if ($query->search !== '') {
                $haystacks = [$contentId];
                if ($display->kind === JsonKind::Object) {
                    foreach (['text', 'caption'] as $field) {
                        $value = $display->optional($field);
                        if ($value !== null && is_string($value->jsonSerialize())) {
                            $haystacks[] = $value->string();
                        }
                    }
                }
                if (!array_any($haystacks, static fn (string $text): bool => mb_stripos($text, $query->search) !== false)) {
                    continue;
                }
            }
            $issues = $this->issues->forContent($id);
            $impacts = array_map(static fn (JsonValue $issue): string => $issue->get('impact')->string(), $issues);
            if ($query->impacts !== [] && !(($issues === [] && in_array('none', $query->impacts, true)) || array_intersect($impacts, $query->impacts) !== [])) {
                continue;
            }
            $entries[] = ['order' => $id, 'type' => $type, 'disclosure' => $disclosure, 'url' => $url, 'value' => JsonValue::object(['id' => JsonValue::scalar($contentId), 'pageUrl' => JsonValue::scalar($url), 'contentType' => JsonValue::scalar($type), 'contentHtmlTag' => JsonValue::scalar($row->text('html_tag')), 'contentDisplay' => $display, 'disclosureType' => JsonValue::scalar($disclosure), 'configurationRef' => JsonValue::scalar($row->nullableText('configuration_ref')), 'configurationName' => JsonValue::scalar($row->nullableText('configuration_name')), 'isDisclosed' => JsonValue::scalar($configurationRef === null ? null : $disclosureFlag), 'issues' => JsonValue::list($issues)])];
        }
        $key = match ($query->sort) {
            ContentSort::Added => 'order', ContentSort::Type => 'type', ContentSort::Disclosure => 'disclosure', ContentSort::Url => 'url'
        };
        usort($entries, static function (array $a, array $b) use ($query, $key): int {
            $result = $a[$key] <=> $b[$key];
            if ($query->direction === SortDirection::Desc) {
                $result = -$result;
            }
            return $result !== 0 ? $result : $a['order'] <=> $b['order'];
        });
        $total = count($entries);
        $page = array_slice($entries, ($query->number - 1) * $query->size, $query->size);
        return new PageResult(array_column($page, 'value'), $total, $query->number, $query->size);
    }

    public function pageUrls(): JsonValue
    {
        $options = [];
        foreach ($this->connection->fetchAllAssociative('SELECT p.page_url, COUNT(ci.id) AS content_count FROM veratag_pages p JOIN veratag_content_items ci ON p.id = ci.page_id GROUP BY p.id, p.page_url ORDER BY p.page_url') as $data) {
            $row = new Row($data);
            $options[] = JsonValue::object(['pageUrl' => JsonValue::scalar($row->text('page_url')), 'contentCount' => JsonValue::scalar($row->integer('content_count'))]);
        }
        return JsonValue::object(['pageUrls' => JsonValue::list($options)]);
    }
}
