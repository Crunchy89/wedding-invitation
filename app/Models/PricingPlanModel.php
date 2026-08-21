<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Persists pricing / package plan catalog entries.
 */
class PricingPlanModel extends Model
{
    protected $table         = 'pricing_plans';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'name', 'price_label', 'period_label', 'is_featured', 'is_active', 'sort_order',
    ];

    /**
     * Return active pricing plans ordered by sort_order.
     *
     * @return list<array<string, mixed>>
     */
    public function activeOrdered(): array
    {
        return $this->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->findAll();
    }

    /**
     * Find a pricing plan by primary key as an array row.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $row = $this->find($id);

        return is_array($row) ? $row : null;
    }
}
