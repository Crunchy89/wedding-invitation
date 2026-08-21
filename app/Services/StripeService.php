<?php

namespace App\Services;

use Config\Stripe as StripeConfig;
use RuntimeException;
use Stripe\Checkout\Session;
use Stripe\Stripe;
use Stripe\Webhook;

/**
 * Thin Stripe Checkout and webhook wrapper with demo/live gateway detection.
 */
class StripeService
{
    protected StripeConfig $config;

    /**
     * Currencies where Stripe expects the major unit (no ×100).
     * @see https://docs.stripe.com/currencies#zero-decimal
     *
     * @var list<string>
     */
    protected array $zeroDecimal = [
        'bif', 'clp', 'djf', 'gnf', 'jpy', 'kmf', 'krw', 'mga',
        'pyg', 'rwf', 'vnd', 'vuv', 'xaf', 'xof', 'xpf',
    ];

    /**
     * Zero-decimal for humans, but API still wants ×100 with trailing 00.
     * @see https://docs.stripe.com/currencies#special-cases
     *
     * @var list<string>
     */
    protected array $specialHundred = ['isk', 'ugx'];

    /**
     * @param StripeConfig|null $config Optional Stripe config (defaults to app config)
     */
    public function __construct(?StripeConfig $config = null)
    {
        $this->config = $config ?? config('Stripe');
        if ($this->config->isConfigured()) {
            Stripe::setApiKey($this->config->secretKey);
        }
    }

    /**
     * Whether Stripe secret keys are configured (live gateway).
     *
     * @return bool
     */
    public function isLiveGateway(): bool
    {
        return $this->config->isConfigured();
    }

    /**
     * Configured Stripe currency code (lowercase).
     *
     * @return string
     */
    public function currency(): string
    {
        return strtolower($this->config->currency);
    }

    /**
     * Convert app major-unit amounts (e.g. whole rupiah) to Stripe minor units.
     * IDR is two-decimal in Stripe (Rp 299.000 → unit_amount 29900000).
     *
     * @param int $amountMajor Amount in major currency units
     * @return int Amount in Stripe minor units
     */
    public function toMinorUnits(int $amountMajor): int
    {
        $currency = $this->currency();

        if (in_array($currency, $this->specialHundred, true)) {
            return $amountMajor * 100;
        }

        if (in_array($currency, $this->zeroDecimal, true)) {
            return $amountMajor;
        }

        return $amountMajor * 100;
    }

    /**
     * Create a Stripe Checkout Session for one-time payment.
     *
     * @param list<array{name:string,amount:int,quantity?:int}> $lineItems Amounts in major units
     * @param string $successUrl Redirect URL after success
     * @param string $cancelUrl Redirect URL after cancel
     * @param array<string, mixed> $metadata Session metadata (stringified)
     * @throws RuntimeException When Stripe is not configured
     * @return array{id:string,url:string}
     */
    public function createCheckoutSession(array $lineItems, string $successUrl, string $cancelUrl, array $metadata = []): array
    {
        if (! $this->isLiveGateway()) {
            throw new RuntimeException('Stripe belum dikonfigurasi. Gunakan checkout demo.');
        }

        $stripeLines = [];
        foreach ($lineItems as $item) {
            $stripeLines[] = [
                'quantity'   => $item['quantity'] ?? 1,
                'price_data' => [
                    'currency'     => $this->currency(),
                    'unit_amount'  => $this->toMinorUnits((int) $item['amount']),
                    'product_data' => [
                        'name' => $item['name'],
                    ],
                ],
            ];
        }

        $params = [
            'mode'        => 'payment',
            'success_url' => $successUrl,
            'cancel_url'  => $cancelUrl,
            'line_items'  => $stripeLines,
            'metadata'    => array_map('strval', $metadata),
        ];

        $email = trim((string) ($metadata['email'] ?? ''));
        if ($email !== '') {
            $params['customer_email'] = $email;
        }

        $session = Session::create($params);

        return ['id' => $session->id, 'url' => (string) $session->url];
    }

    /**
     * Retrieve an existing Checkout Session by id.
     *
     * @param string $sessionId Stripe session id
     * @throws RuntimeException When Stripe is not configured
     * @return Session
     */
    public function retrieveSession(string $sessionId): Session
    {
        if (! $this->isLiveGateway()) {
            throw new RuntimeException('Stripe belum dikonfigurasi.');
        }

        return Session::retrieve($sessionId);
    }

    /**
     * Verify and parse a Stripe webhook payload.
     *
     * @param string $payload Raw request body
     * @param string $signature Stripe-Signature header value
     * @throws RuntimeException When the webhook secret is missing
     * @return \Stripe\Event
     */
    public function constructWebhookEvent(string $payload, string $signature)
    {
        if ($this->config->webhookSecret === '') {
            throw new RuntimeException('Rahasia webhook Stripe belum dikonfigurasi.');
        }

        return Webhook::constructEvent($payload, $signature, $this->config->webhookSecret);
    }

    /**
     * Normalize payment_intent from a Checkout Session (string id or expanded object).
     *
     * @param mixed $paymentIntent Session payment_intent field
     * @return string|null Payment intent id, or null when absent
     */
    public static function paymentIntentId(mixed $paymentIntent): ?string
    {
        if (is_string($paymentIntent) && $paymentIntent !== '') {
            return $paymentIntent;
        }

        if (is_object($paymentIntent) && isset($paymentIntent->id) && is_string($paymentIntent->id)) {
            return $paymentIntent->id;
        }

        return null;
    }
}
