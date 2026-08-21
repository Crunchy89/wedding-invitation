<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Persists line items belonging to a checkout order.
 */
class OrderItemModel extends Model
{
    protected $table         = 'order_items';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'order_id', 'order_addon_id', 'name', 'price_amount',
    ];
}
