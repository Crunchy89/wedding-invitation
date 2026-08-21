<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Persists feature bullet rows belonging to a pricing plan.
 */
class PricingPlanFeatureModel extends Model
{
    protected $table         = 'pricing_plan_features';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['pricing_plan_id', 'feature_text', 'sort_order'];

    /**
     * List features for a pricing plan ordered by sort_order.
     *
     * @return list<array<string, mixed>>
     */
    public function forPlan(int $planId): array
    {
        return $this->where('pricing_plan_id', $planId)
            ->orderBy('sort_order', 'ASC')
            ->findAll();
    }
}
