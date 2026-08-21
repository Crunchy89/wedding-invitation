<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Persists gallery images attached to a wedding invitation.
 */
class GalleryModel extends Model
{
    protected $table         = 'galleries';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['wedding_id', 'image_url', 'caption', 'sort_order'];

    /**
     * List gallery images for a wedding ordered by sort_order.
     *
     * @return list<array<string, mixed>>
     */
    public function forWedding(int $weddingId): array
    {
        return $this->where('wedding_id', $weddingId)
            ->orderBy('sort_order', 'ASC')
            ->findAll();
    }

    /**
     * Next sort_order value for a new gallery image under the wedding.
     */
    public function nextSortOrder(int $weddingId): int
    {
        $row = $this->selectMax('sort_order')
            ->where('wedding_id', $weddingId)
            ->first();

        return (int) ($row['sort_order'] ?? 0) + 1;
    }

    /**
     * Insert a gallery image for a wedding and return the new id.
     *
     * @param array{image_url:string,caption?:string|null,sort_order:int} $data
     */
    public function addForWedding(int $weddingId, array $data): int|false
    {
        return $this->insert([
            'wedding_id' => $weddingId,
            'image_url'  => $data['image_url'],
            'caption'    => $data['caption'] ?? null,
            'sort_order' => $data['sort_order'],
        ], true);
    }

    /**
     * Find a gallery image owned by the given wedding.
     *
     * @return array<string, mixed>|null
     */
    public function findOwned(int $id, int $weddingId): ?array
    {
        $row = $this->where('id', $id)->where('wedding_id', $weddingId)->first();

        return is_array($row) ? $row : null;
    }

    /**
     * Delete a gallery image only if it belongs to the wedding.
     */
    public function deleteOwned(int $id, int $weddingId): bool
    {
        return (bool) $this->where('id', $id)->where('wedding_id', $weddingId)->delete();
    }
}
