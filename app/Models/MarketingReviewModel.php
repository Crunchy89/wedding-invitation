<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Persists marketing testimonial / review entries for the public site.
 */
class MarketingReviewModel extends Model
{
    protected $table         = 'marketing_reviews';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'couple_name', 'location', 'quote', 'rating', 'avatar_url',
        'is_active', 'sort_order',
    ];

    /**
     * Return active reviews ordered by sort_order then id.
     *
     * @return list<array<string, mixed>>
     */
    public function activeOrdered(): array
    {
        return $this->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }
}
