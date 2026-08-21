<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Persists guest well-wishes left on a wedding invitation.
 */
class WishModel extends Model
{
    protected $table         = 'wishes';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['wedding_id', 'rsvp_id', 'name', 'message'];

    /**
     * Recent wishes for a wedding, newest first.
     *
     * @return list<array<string, mixed>>
     */
    public function recentForWedding(int $weddingId, int $limit = 20): array
    {
        return $this->where('wedding_id', $weddingId)
            ->orderBy('id', 'DESC')
            ->findAll($limit);
    }
}
