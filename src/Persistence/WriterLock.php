<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Persistence;

use Closure;
use VeraTag\Bolt\Domain\IntegrationError;

final readonly class WriterLock
{
    public function __construct(private string $storageDirectory)
    {
    }

    /**
     * @template T
     * @param Closure(): T $operation
     * @return T
     */
    public function run(Closure $operation)
    {
        $path = $this->storageDirectory . '/writer.lock';
        if (!is_dir($this->storageDirectory) || is_link($this->storageDirectory) || is_link($path)) {
            throw new IntegrationError('veratag_storage_invalid', 'Private storage is unavailable or unsafe.', 500);
        }
        $handle = fopen($path, 'c+b');
        if ($handle === false) {
            throw new IntegrationError('veratag_storage_invalid', 'Writer lock cannot be opened.', 500);
        }
        try {
            if (!flock($handle, LOCK_EX | LOCK_NB)) {
                throw new IntegrationError('veratag_writer_busy', 'A synchronization operation is already in progress.', 409);
            }
            return $operation();
        } finally {
            fclose($handle);
        }
    }
}
