<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Persists package / plan payment records tied to weddings (e.g. Stripe).
 */
class PackagePaymentModel extends Model
{
    protected $table         = 'package_payments';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'wedding_id', 'pricing_plan_id', 'amount_label', 'amount_total', 'status', 'method',
        'stripe_session_id', 'stripe_payment_intent', 'paid_at',
    ];

    /**
     * Update the pending payment row for a wedding.
     *
     * @param array<string, mixed> $data
     */
    public function updatePendingForWedding(int $weddingId, array $data): bool
    {
        return $this->where('wedding_id', $weddingId)
            ->where('status', 'pending')
            ->set($data)
            ->update();
    }

    /**
     * Update the paid payment row for a wedding.
     *
     * @param array<string, mixed> $data
     */
    public function updatePaidForWedding(int $weddingId, array $data): bool
    {
        return $this->where('wedding_id', $weddingId)
            ->where('status', 'paid')
            ->set($data)
            ->update();
    }
}
