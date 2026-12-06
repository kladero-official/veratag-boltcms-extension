<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Persistence;

use Doctrine\DBAL\Connection;
use VeraTag\Bolt\Domain\Configuration;
use VeraTag\Bolt\Domain\Placement;
use VeraTag\Bolt\Domain\TextTemplate;
use VeraTag\Bolt\Domain\JsonEncoder;
use VeraTag\Bolt\Domain\JsonDecoder;
use VeraTag\Bolt\Domain\JsonValue;

final readonly class DictionaryRepository
{
    public function __construct(private Connection $connection, private JsonEncoder $encoder, private JsonDecoder $decoder)
    {
    }

    public function upsertConfiguration(string $ref, Configuration $value): void
    {
        $this->upsert('veratag_configurations', $ref, ['name' => $value->name, 'issues_json' => $this->encoder->encode($value->json->get('issues')), 'placement_refs_json' => $this->encoder->encode($value->json->get('placementRefs')), 'slots_json' => $this->encoder->encode($value->json->get('slots'))]);
    }

    public function upsertPlacement(string $ref, Placement $value): void
    {
        $this->upsert('veratag_placements', $ref, ['name' => $value->name, 'issues_json' => $this->encoder->encode($value->json->get('issues')), 'schema_json' => $this->encoder->encode($value->json->get('schema')), 'renderer_json' => $this->encoder->encode($value->json->get('renderScript')), 'params_json' => $this->encoder->encode($value->params), 'bindings_json' => $this->encoder->encode($value->json->get('slotBindings'))]);
    }

    public function upsertTemplate(string $ref, TextTemplate $value): void
    {
        $this->upsert('veratag_text_templates', $ref, ['name' => $value->name, 'issues_json' => $this->encoder->encode($value->json->get('issues')), 'texts_json' => $this->encoder->encode($value->json->get('texts'))]);
    }

    /** @param array<string,string> $data */
    private function upsert(string $table, string $ref, array $data): void
    {
        // The table name comes only from the three fixed methods above.
        $existing = $this->connection->fetchOne('SELECT ref FROM ' . $table . ' WHERE ref = ?', [$ref]);
        if ($existing === false) {
            $this->connection->insert($table, ['ref' => $ref] + $data);
        } else {
            $this->connection->update($table, $data, ['ref' => $ref]);
        }
    }

    public function configurations(): JsonValue
    {
        $values = [];
        foreach ($this->connection->fetchAllAssociative('SELECT ref, name, issues_json, placement_refs_json, slots_json FROM veratag_configurations ORDER BY ref') as $data) {
            $r = new Row($data);
            $values[$r->text('ref')] = JsonValue::object(['name' => JsonValue::scalar($r->text('name')), 'issues' => $this->decoder->decode($r->text('issues_json')), 'placementRefs' => $this->decoder->decode($r->text('placement_refs_json')), 'slots' => $this->decoder->decode($r->text('slots_json'))]);
        }
        return JsonValue::object($values);
    }

    public function placements(): JsonValue
    {
        $values = [];
        foreach ($this->connection->fetchAllAssociative('SELECT ref, name, issues_json, schema_json, renderer_json, params_json, bindings_json FROM veratag_placements ORDER BY ref') as $data) {
            $r = new Row($data);
            $values[$r->text('ref')] = JsonValue::object(['name' => JsonValue::scalar($r->text('name')), 'issues' => $this->decoder->decode($r->text('issues_json')), 'schema' => $this->decoder->decode($r->text('schema_json')), 'renderScript' => $this->decoder->decode($r->text('renderer_json')), 'rawParams' => $this->decoder->decode($r->text('params_json')), 'slotBindings' => $this->decoder->decode($r->text('bindings_json'))]);
        }
        return JsonValue::object($values);
    }

    public function templates(): JsonValue
    {
        $values = [];
        foreach ($this->connection->fetchAllAssociative('SELECT ref, name, issues_json, texts_json FROM veratag_text_templates ORDER BY ref') as $data) {
            $r = new Row($data);
            $values[$r->text('ref')] = JsonValue::object(['name' => JsonValue::scalar($r->text('name')), 'issues' => $this->decoder->decode($r->text('issues_json')), 'texts' => $this->decoder->decode($r->text('texts_json'))]);
        }
        return JsonValue::object($values);
    }

    /**
     * @param array<string,Configuration> $configurations
     * @param array<string,Placement> $placements
     * @param array<string,TextTemplate> $templates
     */
    public function retain(array $configurations, array $placements, array $templates): void
    {
        $this->retainReferences('veratag_configurations', array_keys($configurations));
        $this->retainReferences('veratag_placements', array_keys($placements));
        $this->retainReferences('veratag_text_templates', array_keys($templates));
    }

    /** @param list<string> $retained */
    private function retainReferences(string $table, array $retained): void
    {
        // Read only the identity: an obsolete malformed payload must not block a replacement pull.
        foreach ($this->connection->fetchAllAssociative('SELECT ref FROM ' . $table) as $data) {
            $ref = (new Row($data))->text('ref');
            if (!in_array($ref, $retained, true)) {
                $this->connection->delete($table, ['ref' => $ref]);
            }
        }
    }
}
