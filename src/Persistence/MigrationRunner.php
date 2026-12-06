<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Persistence;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;
use VeraTag\Bolt\Domain\IntegrationError;

final readonly class MigrationRunner
{
    public function __construct(private Connection $connection)
    {
    }

    public function currentVersion(): int
    {
        $schema = $this->connection->createSchemaManager();
        if (!$schema->tablesExist(['veratag_schema_version'])) {
            return 0;
        }
        $row = $this->connection->fetchAssociative('SELECT version FROM veratag_schema_version WHERE id = ?', [1]);
        return $row === false ? 0 : (new Row($row))->integer('version');
    }

    public function migrate(): int
    {
        $current = $this->currentVersion();
        if ($current > 1 || $current < 0) {
            throw new IntegrationError('veratag_schema_version', 'Unsupported database schema version.', 500);
        }
        $manager = $this->connection->createSchemaManager();
        foreach ($this->tables() as $table) {
            if (!$manager->tablesExist([$table->getName()])) {
                if ($current === 1) {
                    throw new IntegrationError('veratag_schema_drift', 'Required table is missing: ' . $table->getName(), 500);
                }
                $manager->createTable($table);
            }
            $actual = $manager->introspectTable($table->getName());
            foreach ($table->getColumns() as $column) {
                if (!$actual->hasColumn($column->getName())) {
                    throw new IntegrationError('veratag_schema_drift', 'Required database column is missing.', 500);
                }
            }
        }
        if ($current === 0) {
            $this->connection->insert('veratag_schema_version', ['id' => 1, 'version' => 1]);
        }
        return 1;
    }

    /** @return list<Table> */
    private function tables(): array
    {
        $schema = new Table('veratag_schema_version');
        $schema->addColumn('id', Types::INTEGER);
        $schema->addColumn('version', Types::INTEGER);
        $schema->setPrimaryKey(['id']);
        $settings = $this->idTable('veratag_settings', false);
        $settings->addColumn('payload', Types::TEXT);
        $batch = $this->idTable('veratag_batches');
        $batch->addColumn('fetched_at', Types::STRING, ['length' => 40]);
        $batch->addColumn('content_count', Types::INTEGER);
        $batch->addColumn('channel_json', Types::TEXT);
        $pages = $this->idTable('veratag_pages');
        $pages->addColumn('batch_id', Types::INTEGER);
        $pages->addColumn('page_url', Types::TEXT);
        $pages->addColumn('url_hash', Types::STRING, ['length' => 64]);
        $pages->addUniqueIndex(['url_hash']);
        $content = $this->idTable('veratag_content_items');
        $content->addColumn('page_id', Types::INTEGER);
        $content->addColumn('content_id', Types::TEXT);
        $content->addColumn('content_hash', Types::STRING, ['length' => 64]);
        $content->addColumn('content_type', Types::STRING, ['length' => 255]);
        $content->addColumn('html_tag', Types::STRING, ['length' => 255]);
        $content->addColumn('display_json', Types::TEXT);
        $content->addColumn('disclosed', Types::BOOLEAN, ['notnull' => false]);
        $content->addColumn('disclosure_type', Types::STRING, ['length' => 255, 'notnull' => false]);
        $content->addColumn('configuration_ref', Types::STRING, ['length' => 255, 'notnull' => false]);
        $content->addColumn('issues_json', Types::TEXT);
        $content->addUniqueIndex(['page_id', 'content_hash']);
        $issues = $this->idTable('veratag_content_item_issues');
        $issues->addColumn('content_item_id', Types::INTEGER);
        $issues->addColumn('payload', Types::TEXT);
        $issues->addIndex(['content_item_id']);
        $configuration = $this->dictionary('veratag_configurations');
        $configuration->addColumn('name', Types::TEXT);
        $configuration->addColumn('issues_json', Types::TEXT);
        $configuration->addColumn('placement_refs_json', Types::TEXT);
        $configuration->addColumn('slots_json', Types::TEXT);
        $placement = $this->dictionary('veratag_placements');
        $placement->addColumn('name', Types::TEXT);
        $placement->addColumn('issues_json', Types::TEXT);
        $placement->addColumn('schema_json', Types::TEXT);
        $placement->addColumn('renderer_json', Types::TEXT);
        $placement->addColumn('params_json', Types::TEXT);
        $placement->addColumn('bindings_json', Types::TEXT);
        $template = $this->dictionary('veratag_text_templates');
        $template->addColumn('name', Types::TEXT);
        $template->addColumn('issues_json', Types::TEXT);
        $template->addColumn('texts_json', Types::TEXT);
        $renderers = new Table('veratag_render_scripts');
        $renderers->addColumn('filename', Types::STRING, ['length' => 255]);
        $renderers->addColumn('version', Types::STRING, ['length' => 255]);
        $renderers->addColumn('digest', Types::STRING, ['length' => 64]);
        $renderers->addColumn('fetched_at', Types::STRING, ['length' => 40]);
        $renderers->setPrimaryKey(['filename']);
        $rendererStatuses = new Table('veratag_render_script_fetch_statuses');
        $rendererStatuses->addColumn('filename', Types::STRING, ['length' => 255]);
        $rendererStatuses->addColumn('version', Types::STRING, ['length' => 255]);
        $rendererStatuses->addColumn('ok', Types::BOOLEAN);
        $rendererStatuses->addColumn('message', Types::TEXT, ['notnull' => false]);
        $rendererStatuses->addColumn('fetched_at', Types::STRING, ['length' => 40]);
        $rendererStatuses->setPrimaryKey(['filename', 'version']);
        $log = $this->idTable('veratag_push_received_log');
        $log->addColumn('received_at', Types::STRING, ['length' => 40]);
        $log->addColumn('instruction', Types::STRING, ['length' => 255]);
        $log->addColumn('ref', Types::TEXT, ['notnull' => false]);
        $log->addColumn('applied', Types::BOOLEAN);
        $log->addColumn('error_message', Types::TEXT, ['notnull' => false]);
        return [$schema, $settings, $batch, $pages, $content, $issues, $configuration, $placement, $template, $renderers, $rendererStatuses, $log];
    }

    private function idTable(string $name, bool $auto = true): Table
    {
        $table = new Table($name);
        $table->addColumn('id', Types::INTEGER, ['autoincrement' => $auto]);
        $table->setPrimaryKey(['id']);
        return $table;
    }

    private function dictionary(string $name): Table
    {
        $table = new Table($name);
        $table->addColumn('ref', Types::STRING, ['length' => 255]);
        $table->setPrimaryKey(['ref']);
        return $table;
    }
}
