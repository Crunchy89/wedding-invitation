<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Application rate limits (per IP). Helps blunt abuse / flooding.
 * Edge DDoS protection still needs a CDN/WAF (Cloudflare, etc.).
 */
class RateLimit extends BaseConfig
{
    /** Global site traffic */
    public int $globalCapacity = 120;

    public int $globalSeconds = 60;

    /** Login / register / owner login */
    public int $authCapacity = 10;

    public int $authSeconds = 60;

    /** Template checkout + demo pay confirm */
    public int $checkoutCapacity = 15;

    public int $checkoutSeconds = 60;

    /** Public RSVP / gift posts */
    public int $formCapacity = 20;

    public int $formSeconds = 60;

    /** Stripe webhooks (provider retries) */
    public int $webhookCapacity = 60;

    public int $webhookSeconds = 60;

    public function __construct()
    {
        parent::__construct();

        $this->globalCapacity   = (int) env('rateLimit.globalCapacity', $this->globalCapacity);
        $this->globalSeconds    = (int) env('rateLimit.globalSeconds', $this->globalSeconds);
        $this->authCapacity     = (int) env('rateLimit.authCapacity', $this->authCapacity);
        $this->authSeconds      = (int) env('rateLimit.authSeconds', $this->authSeconds);
        $this->checkoutCapacity = (int) env('rateLimit.checkoutCapacity', $this->checkoutCapacity);
        $this->checkoutSeconds  = (int) env('rateLimit.checkoutSeconds', $this->checkoutSeconds);
        $this->formCapacity     = (int) env('rateLimit.formCapacity', $this->formCapacity);
        $this->formSeconds      = (int) env('rateLimit.formSeconds', $this->formSeconds);
        $this->webhookCapacity  = (int) env('rateLimit.webhookCapacity', $this->webhookCapacity);
        $this->webhookSeconds   = (int) env('rateLimit.webhookSeconds', $this->webhookSeconds);
    }

    /**
     * @return array{capacity:int,seconds:int,bucket:string}
     */
    public function profile(string $name): array
    {
        return match ($name) {
            'auth' => [
                'capacity' => $this->authCapacity,
                'seconds'  => $this->authSeconds,
                'bucket'   => 'auth',
            ],
            'checkout' => [
                'capacity' => $this->checkoutCapacity,
                'seconds'  => $this->checkoutSeconds,
                'bucket'   => 'checkout',
            ],
            'form' => [
                'capacity' => $this->formCapacity,
                'seconds'  => $this->formSeconds,
                'bucket'   => 'form',
            ],
            'webhook' => [
                'capacity' => $this->webhookCapacity,
                'seconds'  => $this->webhookSeconds,
                'bucket'   => 'webhook',
            ],
            default => [
                'capacity' => $this->globalCapacity,
                'seconds'  => $this->globalSeconds,
                'bucket'   => 'global',
            ],
        };
    }
}
