<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Persists optional order add-on catalog entries.
 */
class OrderAddonModel extends Model
{
    protected $table         = 'order_addons';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'slug', 'name', 'description', 'price_amount', 'is_active', 'sort_order',
    ];

    /**
     * Return active add-ons ordered by sort_order.
     *
     * @return list<array<string, mixed>>
     */
    public function activeOrdered(): array
    {
        return $this->where('is_active', 1)->orderBy('sort_order', 'ASC')->findAll();
    }
}
