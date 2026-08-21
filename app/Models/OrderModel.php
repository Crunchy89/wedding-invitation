<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Persists checkout orders for invite packages and payment session lookups.
 */
class OrderModel extends Model
{
    protected $table         = 'orders';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'order_code', 'email', 'name', 'groom_name', 'bride_name', 'wedding_date',
        'invite_template_id', 'amount_total', 'currency', 'status',
        'stripe_session_id', 'stripe_payment_intent', 'user_id', 'wedding_id',
        'credentials_sent_at',
    ];

    /**
     * Find an order by its public order code.
     *
     * @return array<string, mixed>|null
     */
    public function findByCode(string $code): ?array
    {
        return $this->where('order_code', $code)->first();
    }

    /**
     * Find an order by Stripe Checkout session id.
     *
     * @return array<string, mixed>|null
     */
    public function findBySession(string $sessionId): ?array
    {
        return $this->where('stripe_session_id', $sessionId)->first();
    }
}
