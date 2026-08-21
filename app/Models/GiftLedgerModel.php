<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Persists gift ledger / audit trail rows for gift amount changes.
 */
class GiftLedgerModel extends Model
{
    protected $table         = 'gift_ledger';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['gift_id', 'wedding_id', 'action', 'amount', 'note', 'created_at'];
}
