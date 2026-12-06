<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Sync;

use VeraTag\Bolt\Domain\CachedRenderer;
use VeraTag\Bolt\Domain\IntegrationError;
use VeraTag\Bolt\Domain\RendererRequirement;

final readonly class RendererFileStore
{
    public function __construct(private string $storageDirectory)
    {
    }

    private function directory(): string
    {
        $directory = $this->storageDirectory . '/render-scripts';
        if (!is_dir($directory) || is_link($directory) || is_link($this->storageDirectory)) {
            throw new IntegrationError('veratag_storage_invalid', 'Private renderer directory is missing or unsafe.', 500);
        }
        return $directory;
    }

    public function name(RendererRequirement $required, string $digest): string
    {
        if (preg_match('/\A[a-f0-9]{64}\z/D', $digest) !== 1) {
            throw IntegrationError::invalid('renderer digest');
        }
        return 'renderer-' . hash('sha256', $required->fileName . "\0" . $required->version . "\0" . $digest) . '.js';
    }

    public function write(CachedRenderer $entry): void
    {
        $directory = $this->directory();
        $target = $directory . '/' . $this->name($entry->requirement, $entry->digest);
        if (is_link($target)) {
            throw new IntegrationError('veratag_storage_invalid', 'Renderer target is a symbolic link.', 500);
        }
        if (is_file($target) && hash_file('sha256', $target) === $entry->digest) {
            return;
        }
        $temp = $directory . '/pending-' . bin2hex(random_bytes(16)) . '.tmp';
        $handle = fopen($temp, 'xb');
        if ($handle === false) {
            throw new IntegrationError('veratag_renderer_write', 'Cannot create private renderer file.', 500);
        }
        try {
            if (fwrite($handle, $entry->bytes) !== strlen($entry->bytes) || !fflush($handle)) {
                throw new IntegrationError('veratag_renderer_write', 'Cannot write complete renderer file.', 500);
            }
            fclose($handle);
            $handle = null;
            if (!rename($temp, $target)) {
                throw new IntegrationError('veratag_renderer_write', 'Cannot publish renderer file.', 500);
            }
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }
            if (is_file($temp) && !unlink($temp)) {
                throw new IntegrationError('veratag_renderer_write', 'Cannot remove incomplete renderer file.', 500);
            }
        }
    }

    public function read(RendererRequirement $required, string $digest, string $at): ?CachedRenderer
    {
        $path = $this->directory() . '/' . $this->name($required, $digest);
        if (!is_file($path) || is_link($path) || !is_readable($path)) {
            return null;
        }
        $bytes = file_get_contents($path, false, null, 0, 1048577);
        if ($bytes === false || trim($bytes) === '' || strlen($bytes) > 1048576 || !hash_equals($digest, hash('sha256', $bytes))) {
            return null;
        }
        return new CachedRenderer($required, $digest, $bytes, $at);
    }

    /** @param list<string> $retained */
    public function collect(array $retained): void
    {
        $directory = $this->directory();
        $names = scandir($directory);
        if ($names === false) {
            throw new IntegrationError('veratag_storage_invalid', 'Cannot enumerate private renderer storage.', 500);
        }
        foreach ($names as $name) {
            if (preg_match('/\A(?:renderer-[a-f0-9]{64}\.js|pending-[a-f0-9]{32}\.tmp)\z/D', $name) !== 1 || in_array($name, $retained, true)) {
                continue;
            }
            $file = $directory . '/' . $name;
            if (is_link($file) || !is_file($file) || !unlink($file)) {
                throw new IntegrationError('veratag_storage_invalid', 'Cannot safely remove unused renderer file.', 500);
            }
        }
    }
}
