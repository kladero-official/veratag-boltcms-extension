<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Persistence;

use Closure;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use VeraTag\Bolt\Domain\IntegrationError;

final readonly class TransactionService
{
    public function __construct(private Connection $connection)
    {
    }

    /**
     * @template T
     * @param Closure(): T $operation
     * @return T
     */
    public function execute(Closure $operation)
    {
        try {
            return $this->connection->transactional($operation);
        } catch (Exception) {
            throw new IntegrationError('veratag_persistence_failure', 'The database transaction failed.', 500);
        }
    }
}
