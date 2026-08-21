<?php

namespace App\Services;

use App\Models\PackagePaymentModel;
use App\Models\PricingPlanModel;
use App\Models\UserModel;
use App\Models\WeddingModel;
use App\Models\WeddingStatsModel;
use RuntimeException;

/**
 * Couple registration, package selection/payment, and invite publish controls.
 */
class CoupleService
{
    /**
     * Wire user, wedding, plan, payment, and stats models.
     */
    public function __construct(
        protected UserModel $users = new UserModel(),
        protected WeddingModel $weddings = new WeddingModel(),
        protected PricingPlanModel $plans = new PricingPlanModel(),
        protected PackagePaymentModel $payments = new PackagePaymentModel(),
        protected WeddingStatsModel $stats = new WeddingStatsModel(),
        protected AppCacheService $cache = new AppCacheService(),
    ) {
    }

    /**
     * Sign up couple + create draft wedding (and optional plan) in one transaction.
     *
     * @param array<string, mixed> $data Registration fields (name, email, password, couple names, date, optional plan)
     * @throws RuntimeException When email exists, plan is invalid, or the transaction fails
     * @throws \Throwable Re-thrown after rolling back the transaction
     * @return array{user_id:int,wedding_id:int}
     */
    public function register(array $data): array
    {
        $db = db_connect();
        $db->transStart();

        try {
            if ($this->users->where('email', $data['email'])->first()) {
                throw new RuntimeException('Email sudah terdaftar.');
            }

            $userId = $this->users->insert([
                'name'     => $data['name'],
                'email'    => $data['email'],
                'password' => password_hash($data['password'], PASSWORD_DEFAULT),
                'role'     => 'couple',
            ], true);

            if (! $userId) {
                throw new RuntimeException('Tidak dapat membuat akun.');
            }

            $slug = $this->uniqueSlug($data['groom_name'], $data['bride_name'], $data['wedding_date']);

            $weddingData = [
                'user_id'        => $userId,
                'slug'           => $slug,
                'groom_name'     => $data['groom_name'],
                'bride_name'     => $data['bride_name'],
                'wedding_date'   => $data['wedding_date'],
                'hero_title'     => $data['groom_name'] . ' & ' . $data['bride_name'],
                'hero_subtitle'  => 'Kami mengundang Anda untuk merayakan cinta kami',
                'story'          => '',
                'guest_capacity' => 120,
                'payment_status' => 'none',
                'is_published'   => 0,
            ];

            if (! empty($data['pricing_plan_id'])) {
                $plan = $this->plans->find($data['pricing_plan_id']);
                if (! $plan || ! (int) $plan['is_active']) {
                    throw new RuntimeException('Paket yang dipilih tidak ditemukan.');
                }
                $weddingData['pricing_plan_id'] = (int) $plan['id'];
                $weddingData['payment_status']  = 'pending';
            }

            $weddingId = $this->weddings->insert($weddingData, true);
            if (! $weddingId) {
                throw new RuntimeException('Tidak dapat membuat draf pernikahan.');
            }

            $this->stats->insert([
                'wedding_id'          => $weddingId,
                'rsvp_yes_count'      => 0,
                'rsvp_no_count'       => 0,
                'rsvp_maybe_count'    => 0,
                'seats_reserved'      => 0,
                'gifts_confirmed_sum' => 0,
                'updated_at'          => date('Y-m-d H:i:s'),
            ]);

            (new AuditService())->log(
                (int) $weddingId,
                'couple',
                'registered',
                'Pasangan mendaftar: ' . $data['email'],
                (int) $userId
            );

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new RuntimeException('Transaksi pendaftaran gagal.');
            }

            return ['user_id' => (int) $userId, 'wedding_id' => (int) $weddingId];
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Choose / change package (sets pending until paid).
     *
     * @param int $weddingId Wedding id
     * @param int $planId pricing_plans.id
     * @throws RuntimeException When wedding/plan is invalid or the transaction fails
     * @throws \Throwable Re-thrown after rolling back the transaction
     * @return void
     */
    public function selectPackage(int $weddingId, int $planId): void
    {
        $db = db_connect();
        $db->transStart();

        try {
            $wedding = $this->weddings->find($weddingId);
            if ($wedding === null) {
                throw new RuntimeException('Pernikahan tidak ditemukan.');
            }
            if ((int) $wedding->is_published === 1) {
                throw new RuntimeException('Batalkan publikasi terlebih dahulu sebelum mengganti paket.');
            }

            $plan = $this->plans->find($planId);
            if ($plan === null || ! (int) $plan['is_active']) {
                throw new RuntimeException('Paket tidak ditemukan.');
            }

            // If already paid for same plan, keep paid
            $status = ((int) ($wedding->pricing_plan_id ?? 0) === $planId && $wedding->payment_status === 'paid')
                ? 'paid'
                : 'pending';

            $this->weddings->update($weddingId, [
                'pricing_plan_id' => $planId,
                'payment_status'  => $status,
            ]);

            if ($status === 'pending') {
                $this->payments->insert([
                    'wedding_id'      => $weddingId,
                    'pricing_plan_id' => $planId,
                    'amount_label'    => $plan['price_label'],
                    'status'          => 'pending',
                    'method'          => 'demo',
                ]);
            }

            (new AuditService())->log(
                $weddingId,
                'package',
                'selected',
                'Paket dipilih: ' . $plan['name'],
                $planId
            );

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new RuntimeException('Pemilihan paket gagal.');
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Mark package as paid (demo or Stripe).
     *
     * @param int $weddingId Wedding id
     * @param array{method?:string,stripe_session_id?:?string,stripe_payment_intent?:?string,amount_total?:?int} $meta Payment metadata
     * @throws RuntimeException When wedding/plan is invalid or the transaction fails
     * @throws \Throwable Re-thrown after rolling back the transaction
     * @return void
     */
    public function markPackagePaid(int $weddingId, array $meta = []): void
    {
        $db = db_connect();
        $db->transStart();

        try {
            $wedding = $this->weddings->find($weddingId);
            if ($wedding === null) {
                throw new RuntimeException('Pernikahan tidak ditemukan.');
            }
            if (empty($wedding->pricing_plan_id)) {
                throw new RuntimeException('Pilih paket sebelum membayar.');
            }
            if ($wedding->payment_status === 'paid') {
                // Idempotent when Stripe success + webhook both fire
                if (! empty($meta['stripe_session_id'])) {
                    $this->payments
                        ->where('wedding_id', $weddingId)
                        ->where('status', 'paid')
                        ->set([
                            'method'                => $meta['method'] ?? 'stripe',
                            'stripe_session_id'     => $meta['stripe_session_id'],
                            'stripe_payment_intent' => $meta['stripe_payment_intent'] ?? null,
                        ])
                        ->update();
                }

                $db->transComplete();

                return;
            }

            $plan   = $this->plans->find($wedding->pricing_plan_id);
            $now    = date('Y-m-d H:i:s');
            $method = $meta['method'] ?? 'demo';

            $this->weddings->update($weddingId, [
                'payment_status' => 'paid',
            ]);

            $pending = $this->payments
                ->where('wedding_id', $weddingId)
                ->where('status', 'pending')
                ->orderBy('id', 'DESC')
                ->first();

            $paymentData = [
                'status'                => 'paid',
                'paid_at'               => $now,
                'method'                => $method,
                'stripe_session_id'     => $meta['stripe_session_id'] ?? null,
                'stripe_payment_intent' => $meta['stripe_payment_intent'] ?? null,
            ];
            if (isset($meta['amount_total'])) {
                $paymentData['amount_total'] = (int) $meta['amount_total'];
            }

            if ($pending) {
                $this->payments->update($pending['id'], $paymentData);
            } else {
                $this->payments->insert([
                    'wedding_id'      => $weddingId,
                    'pricing_plan_id' => $wedding->pricing_plan_id,
                    'amount_label'    => $plan['price_label'] ?? '0',
                    'amount_total'    => $meta['amount_total'] ?? null,
                    'status'          => 'paid',
                    'method'          => $method,
                    'stripe_session_id'     => $meta['stripe_session_id'] ?? null,
                    'stripe_payment_intent' => $meta['stripe_payment_intent'] ?? null,
                    'paid_at'         => $now,
                ]);
            }

            (new AuditService())->log(
                $weddingId,
                'payment',
                'paid',
                ($method === 'stripe' ? 'Stripe' : 'Demo') . ' — paket dibayar',
                (int) $wedding->pricing_plan_id
            );

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new RuntimeException('Transaksi pembayaran gagal.');
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Demo payment — marks package as paid (no real gateway).
     *
     * @param int $weddingId Wedding id
     * @throws RuntimeException When marking paid fails
     * @return void
     */
    public function payDemo(int $weddingId): void
    {
        $this->markPackagePaid($weddingId, ['method' => 'demo']);
    }

    /**
     * Publish invitation online — only allowed after package is paid.
     *
     * @param int $weddingId Wedding id
     * @throws RuntimeException When unpaid, expired, already published, or the transaction fails
     * @throws \Throwable Re-thrown after rolling back the transaction
     * @return void
     */
    public function publish(int $weddingId): void
    {
        $db = db_connect();
        $db->transStart();

        try {
            $wedding = $this->weddings->find($weddingId);
            if ($wedding === null) {
                throw new RuntimeException('Pernikahan tidak ditemukan.');
            }
            if ($wedding->payment_status !== 'paid') {
                throw new RuntimeException('Publikasi hanya tersedia setelah paket dibayar.');
            }
            if ($wedding->isExpired()) {
                throw new RuntimeException('Tidak dapat mempublikasikan — tanggal pernikahan sudah lewat.');
            }
            if ((int) $wedding->is_published === 1) {
                throw new RuntimeException('Undangan sudah dipublikasikan.');
            }

            $now = date('Y-m-d H:i:s');
            $this->weddings->update($weddingId, [
                'is_published' => 1,
                'published_at' => $now,
            ]);

            (new AuditService())->log(
                $weddingId,
                'wedding',
                'published',
                'Undangan diterbitkan di /i/' . $wedding->slug,
                $weddingId
            );

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new RuntimeException('Transaksi publikasi gagal.');
            }

            // Lazy cache: Redis is filled on first guest visit to /i/{slug}.
            $this->cache->forgetInviteBySlug((string) $wedding->slug);
            $this->cache->forgetCatalogs();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Unpublish an invitation and clear published_at.
     *
     * @param int $weddingId Wedding id
     * @throws RuntimeException When the wedding is missing
     * @return void
     */
    public function unpublish(int $weddingId): void
    {
        $wedding = $this->weddings->find($weddingId);
        if ($wedding === null) {
            throw new RuntimeException('Pernikahan tidak ditemukan.');
        }

        $this->weddings->update($weddingId, [
            'is_published' => 0,
            'published_at' => null,
        ]);

        (new AuditService())->log(
            $weddingId,
            'wedding',
            'unpublished',
            'Undangan dibatalkan terbit (/i/' . $wedding->slug . ')',
            $weddingId
        );

        $this->cache->forgetInviteBySlug((string) $wedding->slug);
        $this->cache->forgetCatalogs();
    }

    /**
     * Build a unique public slug so couples with the same names never clash.
     * Pattern: {groom-bride}-{Ymd} or {groom-bride}-{Ymd}-{code} on collision.
     *
     * @param string $groom Groom name
     * @param string $bride Bride name
     * @param string $weddingDate Wedding date (Y-m-d)
     * @return string
     */
    protected function uniqueSlug(string $groom, string $bride, string $weddingDate): string
    {
        $base = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $groom . '-' . $bride), '-'));
        $base = $base !== '' ? $base : 'wedding';
        $datePart = date('Ymd', strtotime($weddingDate)) ?: date('Ymd');
        $slug     = $base . '-' . $datePart;

        if ($this->weddings->where('slug', $slug)->first() === null) {
            return $slug;
        }

        // Same names + same wedding day → add short unique code
        do {
            $code = strtolower(substr(bin2hex(random_bytes(3)), 0, 5));
            $candidate = $slug . '-' . $code;
        } while ($this->weddings->where('slug', $candidate)->first() !== null);

        return $candidate;
    }
}
