<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Persistence;

use Doctrine\DBAL\Connection;
use VeraTag\Bolt\Domain\JsonValue;
use VeraTag\Bolt\Domain\PageResult;
use VeraTag\Bolt\Domain\PushLogEntry;

final readonly class PushLogRepository
{
    public function __construct(private Connection $connection)
    {
    }

    public function append(PushLogEntry $entry): void
    {
        $this->connection->insert('veratag_push_received_log', ['received_at' => $entry->at, 'instruction' => $entry->instruction, 'ref' => $entry->ref, 'applied' => (int) $entry->ok, 'error_message' => $entry->message]);
    }

    public function page(int $number, int $size): PageResult
    {
        $count = (new Row(['count' => $this->connection->fetchOne('SELECT COUNT(id) FROM veratag_push_received_log')]))->integer('count');
        $query = $this->connection->createQueryBuilder()->select('id', 'received_at', 'instruction', 'ref', 'applied', 'error_message')->from('veratag_push_received_log')->orderBy('id', 'DESC')->setFirstResult(($number - 1) * $size)->setMaxResults($size);
        $content = [];
        foreach ($query->executeQuery()->fetchAllAssociative() as $data) {
            $row = new Row($data);
            $content[] = JsonValue::object(['id' => JsonValue::scalar($row->integer('id')), 'receivedAt' => JsonValue::scalar($row->text('received_at')), 'instruction' => JsonValue::scalar($row->text('instruction')), 'ref' => JsonValue::scalar($row->nullableText('ref')), 'appliedSuccessfully' => JsonValue::scalar($row->nullableBoolean('applied') === true), 'errorMessage' => JsonValue::scalar($row->nullableText('error_message'))]);
        }
        return new PageResult($content, $count, $number, $size);
    }

    public function clear(): void
    {
        $this->connection->executeStatement('DELETE FROM veratag_push_received_log');
    }
}
