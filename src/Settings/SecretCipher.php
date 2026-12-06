<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Settings;

use VeraTag\Bolt\Domain\IntegrationError;

final readonly class SecretCipher
{
    public function __construct(private string $encodedKey)
    {
    }

    public function valid(): bool
    {
        $key = base64_decode($this->encodedKey, true);
        return $key !== false && strlen($key) === SODIUM_CRYPTO_SECRETBOX_KEYBYTES;
    }

    private function key(): string
    {
        $key = base64_decode($this->encodedKey, true);
        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new IntegrationError('veratag_invalid_secret_key', 'Credential encryption key must decode to 32 bytes.', 500);
        }
        return $key;
    }

    public function encrypt(string $plaintext): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return 'v1:' . base64_encode($nonce . sodium_crypto_secretbox($plaintext, $nonce, $this->key()));
    }

    public function decrypt(string $ciphertext): string
    {
        if (!str_starts_with($ciphertext, 'v1:')) {
            throw new IntegrationError('veratag_invalid_ciphertext', 'Stored credential has an invalid format.', 500);
        }
        $bytes = base64_decode(substr($ciphertext, 3), true);
        if ($bytes === false || strlen($bytes) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES) {
            throw new IntegrationError('veratag_invalid_ciphertext', 'Stored credential is malformed.', 500);
        }
        $plaintext = sodium_crypto_secretbox_open(substr($bytes, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($bytes, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $this->key());
        if ($plaintext === false) {
            throw new IntegrationError('veratag_invalid_ciphertext', 'Stored credential authentication failed.', 500);
        }
        return $plaintext;
    }
}
