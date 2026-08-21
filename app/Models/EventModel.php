<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Persists wedding ceremony / reception event schedule rows.
 */
class EventModel extends Model
{
    protected $table         = 'events';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'wedding_id', 'title', 'event_date', 'start_time', 'end_time',
        'venue', 'address', 'map_url', 'sort_order',
    ];

    /**
     * List events for a wedding ordered by sort_order then id.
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
     * Insert or update an event scoped to a wedding.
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
     * Find an event owned by the given wedding.
     *
     * @return array<string, mixed>|null
     */
    public function findOwned(int $id, int $weddingId): ?array
    {
        $row = $this->where('id', $id)->where('wedding_id', $weddingId)->first();

        return is_array($row) ? $row : null;
    }

    /**
     * Delete an event only if it belongs to the wedding.
     */
    public function deleteOwned(int $id, int $weddingId): bool
    {
        return (bool) $this->where('id', $id)->where('wedding_id', $weddingId)->delete();
    }
}
