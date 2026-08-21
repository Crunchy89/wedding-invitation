<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Persists guest list entries for a wedding invitation.
 */
class GuestModel extends Model
{
    protected $table         = 'guests';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['wedding_id', 'name', 'phone', 'side'];

    /**
     * List guests for a wedding ordered by name.
     *
     * @return list<array<string, mixed>>
     */
    public function forWedding(int $weddingId): array
    {
        return $this->where('wedding_id', $weddingId)
            ->orderBy('name', 'ASC')
            ->findAll();
    }

    /**
     * Create a guest under a wedding and return the new id.
     *
     * @param array{name:string,phone?:string|null,side:string} $data
     */
    public function createForWedding(int $weddingId, array $data): int|false
    {
        return $this->insert([
            'wedding_id' => $weddingId,
            'name'       => $data['name'],
            'phone'      => $data['phone'] ?? null,
            'side'       => $data['side'],
        ], true);
    }

    /**
     * Delete a guest only if it belongs to the wedding.
     */
    public function deleteForWedding(int $id, int $weddingId): bool
    {
        return (bool) $this->where('id', $id)
            ->where('wedding_id', $weddingId)
            ->delete();
    }
}
