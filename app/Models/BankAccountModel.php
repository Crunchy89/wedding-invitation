<?php

namespace App\Models;

use App\Services\BankNumberCrypt;
use CodeIgniter\Model;

/**
 * Persists wedding bank-account records used for gift transfers.
 *
 * Account numbers are encrypted at rest and decrypted when loaded for the client.
 */
class BankAccountModel extends Model
{
    protected $table         = 'bank_accounts';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['wedding_id', 'bank_name', 'account_name', 'account_number'];

    protected $beforeInsert = ['encryptAccountNumber'];
    protected $beforeUpdate = ['encryptAccountNumber'];
    protected $afterFind    = ['decryptAccountNumber'];

    /**
     * List all bank accounts for a wedding, oldest first.
     *
     * @return list<array<string, mixed>>
     */
    public function forWedding(int $weddingId): array
    {
        return $this->where('wedding_id', $weddingId)
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    /**
     * Insert or update a bank account scoped to a wedding.
     *
     * @param array<string, mixed> $payload
     */
    public function saveForWedding(int $weddingId, array $payload, ?int $id = null): bool
    {
        $payload['wedding_id'] = $weddingId;

        if ($id) {
            return $this->where('id', $id)
                ->where('wedding_id', $weddingId)
                ->set($payload)
                ->update();
        }

        return (bool) $this->insert($payload);
    }

    /**
     * Find a bank account owned by the given wedding.
     *
     * @return array<string, mixed>|null
     */
    public function findOwned(int $id, int $weddingId): ?array
    {
        $row = $this->where('id', $id)->where('wedding_id', $weddingId)->first();

        return is_array($row) ? $row : null;
    }

    /**
     * Delete a bank account only if it belongs to the wedding.
     */
    public function deleteOwned(int $id, int $weddingId): bool
    {
        return (bool) $this->where('id', $id)->where('wedding_id', $weddingId)->delete();
    }

    /**
     * Encrypt account_number before insert/update.
     *
     * @param array{data?: array<string, mixed>} $data
     * @return array{data?: array<string, mixed>}
     */
    protected function encryptAccountNumber(array $data): array
    {
        if (! isset($data['data']['account_number'])) {
            return $data;
        }

        $data['data']['account_number'] = (new BankNumberCrypt())
            ->encrypt((string) $data['data']['account_number']);

        return $data;
    }

    /**
     * Decrypt account_number after find so controllers/views see plaintext.
     *
     * @param array{data?: mixed, singleton?: bool} $data
     * @return array{data?: mixed, singleton?: bool}
     */
    protected function decryptAccountNumber(array $data): array
    {
        if (! isset($data['data'])) {
            return $data;
        }

        $crypt = new BankNumberCrypt();

        $decryptRow = static function ($row) use ($crypt) {
            if (! is_array($row) || ! isset($row['account_number'])) {
                return $row;
            }

            $row['account_number'] = $crypt->decrypt((string) $row['account_number']);

            return $row;
        };

        if ($data['singleton'] ?? false) {
            $data['data'] = $decryptRow($data['data']);
        } elseif (is_array($data['data'])) {
            foreach ($data['data'] as $i => $row) {
                $data['data'][$i] = $decryptRow($row);
            }
        }

        return $data;
    }
}
