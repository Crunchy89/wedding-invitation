<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Persists love-story timeline entries shown on a wedding invitation.
 */
class LoveStoryModel extends Model
{
    protected $table         = 'love_stories';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'wedding_id', 'year', 'body', 'photo_url', 'sort_order',
    ];

    /**
     * List love-story entries for a wedding ordered by sort_order then id.
     *
     * @return list<array<string, mixed>>
     */
    public function forWedding(int $weddingId): array
    {
        return $this->where('wedding_id', $weddingId)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    /**
     * Next sort_order value for a new entry under the wedding.
     */
    public function nextSortOrder(int $weddingId): int
    {
        $row = $this->selectMax('sort_order')
            ->where('wedding_id', $weddingId)
            ->first();

        return (int) ($row['sort_order'] ?? 0) + 1;
    }

    /**
     * Find a love-story entry owned by the given wedding.
     *
     * @return array<string, mixed>|null
     */
    public function findOwned(int $id, int $weddingId): ?array
    {
        $row = $this->where('id', $id)->where('wedding_id', $weddingId)->first();

        return is_array($row) ? $row : null;
    }

    /**
     * Delete a love-story entry only if it belongs to the wedding.
     */
    public function deleteOwned(int $id, int $weddingId): bool
    {
        return (bool) $this->where('id', $id)->where('wedding_id', $weddingId)->delete();
    }
}
