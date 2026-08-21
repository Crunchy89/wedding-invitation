<?php

namespace App\Models;

use App\Entities\Gift;
use CodeIgniter\Model;

/**
 * Persists monetary gift submissions linked to a wedding.
 */
class GiftModel extends Model
{
    protected $table         = 'gifts';
    protected $primaryKey    = 'id';
    protected $returnType    = Gift::class;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'wedding_id', 'sender_name', 'amount', 'bank_account_id', 'note', 'status',
    ];

    /**
     * List gifts for a wedding, newest first.
     *
     * @return list<Gift>
     */
    public function forWedding(int $weddingId): array
    {
        return $this->where('wedding_id', $weddingId)
            ->orderBy('id', 'DESC')
            ->findAll();
    }
}
