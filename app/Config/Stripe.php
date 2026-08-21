<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Stripe extends BaseConfig
{
    public string $secretKey      = '';
    public string $publishableKey = '';
    public string $webhookSecret  = '';
    public string $currency       = 'idr';

    /**
     * When secret key is empty, checkout uses a local demo confirmation page
     * (still creates accounts + emails) so the app works without Stripe keys.
     *
     * App amounts are stored in major currency units (whole rupiah). StripeService
     * converts to Stripe minor units (IDR is two-decimal: Rp 299.000 → 29900000).
     */
    public bool $demoMode = true;

    public function __construct()
    {
        parent::__construct();

        $this->secretKey      = (string) env('stripe.secretKey', $this->secretKey);
        $this->publishableKey = (string) env('stripe.publishableKey', $this->publishableKey);
        $this->webhookSecret  = (string) env('stripe.webhookSecret', $this->webhookSecret);
        $this->currency       = strtolower((string) env('stripe.currency', $this->currency));

        $demoEnv = env('stripe.demoMode');
        if ($demoEnv !== null) {
            $this->demoMode = filter_var($demoEnv, FILTER_VALIDATE_BOOLEAN);
        } else {
            $this->demoMode = $this->secretKey === '';
        }
    }

    public function isConfigured(): bool
    {
        return $this->secretKey !== '' && ! $this->demoMode;
    }
}
