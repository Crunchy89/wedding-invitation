<?php

namespace App\Services;

use Throwable;

/**
 * Encrypts bank account numbers at rest and decrypts them for display.
 *
 * Ciphertext is prefixed so legacy plaintext rows remain readable until re-saved.
 */
class BankNumberCrypt
{
    public const PREFIX = 'enc:v1:';

    /**
     * Encrypt a plain account number for database storage.
     *
     * @param string $plain Digits / formatted account number from the user
     * @return string Prefixed ciphertext, or empty string / unchanged if already encrypted
     */
    public function encrypt(string $plain): string
    {
        $plain = trim($plain);
        if ($plain === '' || $this->isEncrypted($plain)) {
            return $plain;
        }

        return self::PREFIX . base64_encode(service('encrypter')->encrypt($plain));
    }

    /**
     * Decrypt a stored value for client display.
     * Legacy plaintext rows are returned unchanged.
     *
     * @param string $stored Value from bank_accounts.account_number
     * @return string Plain account number
     */
    public function decrypt(string $stored): string
    {
        $stored = trim($stored);
        if ($stored === '' || ! $this->isEncrypted($stored)) {
            return $stored;
        }

        try {
            $payload = base64_decode(substr($stored, strlen(self::PREFIX)), true);
            if ($payload === false || $payload === '') {
                return $stored;
            }

            return service('encrypter')->decrypt($payload);
        } catch (Throwable) {
            return $stored;
        }
    }

    /**
     * Whether the value looks like ciphertext produced by this service.
     */
    public function isEncrypted(string $value): bool
    {
        return str_starts_with($value, self::PREFIX);
    }
}
