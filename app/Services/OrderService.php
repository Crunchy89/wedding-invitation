<?php

namespace App\Services;

use App\Models\InviteTemplateModel;
use App\Models\OrderAddonModel;
use App\Models\OrderItemModel;
use App\Models\OrderModel;
use App\Models\PackagePaymentModel;
use App\Models\UserModel;
use App\Models\WeddingModel;
use App\Models\WeddingStatsModel;
use RuntimeException;

/**
 * Order catalog, Stripe/demo checkout, fulfillment, and addon/template price seeding.
 */
class OrderService
{
    /**
     * Wire order, user, wedding, Stripe, and mail dependencies.
     */
    public function __construct(
        protected OrderModel $orders = new OrderModel(),
        protected OrderItemModel $items = new OrderItemModel(),
        protected OrderAddonModel $addons = new OrderAddonModel(),
        protected InviteTemplateModel $templates = new InviteTemplateModel(),
        protected UserModel $users = new UserModel(),
        protected WeddingModel $weddings = new WeddingModel(),
        protected WeddingStatsModel $stats = new WeddingStatsModel(),
        protected PackagePaymentModel $payments = new PackagePaymentModel(),
        protected StripeService $stripe = new StripeService(),
        protected MailService $mail = new MailService(),
        protected AppCacheService $cache = new AppCacheService(),
    ) {
    }

    /**
     * Active templates and add-ons for the public order catalog.
     * Cached in Redis — prices/templates change rarely vs catalog page traffic.
     *
     * @return array{templates:list<array<string,mixed>>,addons:list<array<string,mixed>>}
     */
    public function catalog(): array
    {
        return $this->cache->rememberOrderCatalog(fn (): array => $this->buildCatalog());
    }

    /**
     * Build order catalog from the database (uncached).
     *
     * @return array{templates:list<array<string,mixed>>,addons:list<array<string,mixed>>}
     */
    protected function buildCatalog(): array
    {
        $templates = array_map(static function (array $row): array {
            $parts   = explode('#', $row['preview_path'], 2);
            $preview = site_url(ltrim($parts[0], '/')) . '?kpd=' . rawurlencode('Bapak Budi');
            if (isset($parts[1]) && $parts[1] !== '') {
                $preview .= '#' . $parts[1];
            }

            return [
                'id'           => (int) $row['id'],
                'slug'         => $row['slug'],
                'name'         => $row['name'],
                'style'        => $row['style'],
                'image'        => $row['image_url'],
                'preview'      => $preview,
                'price_amount' => (int) ($row['price_amount'] ?? 0),
                'price_label'  => self::formatIdr((int) ($row['price_amount'] ?? 0)),
                'description'  => $row['description'] ?? '',
            ];
        }, $this->templates->activeOrdered());

        $addons = array_map(static function (array $row): array {
            return [
                'id'           => (int) $row['id'],
                'slug'         => $row['slug'],
                'name'         => $row['name'],
                'description'  => $row['description'] ?? '',
                'price_amount' => (int) $row['price_amount'],
                'price_label'  => self::formatIdr((int) $row['price_amount']),
            ];
        }, $this->addons->activeOrdered());

        return compact('templates', 'addons');
    }

    /**
     * Find one catalog template entry by slug.
     *
     * @param string $slug Template slug
     * @return array<string, mixed>|null
     */
    public function findTemplateBySlug(string $slug): ?array
    {
        foreach ($this->catalog()['templates'] as $template) {
            if ($template['slug'] === $slug) {
                return $template;
            }
        }

        return null;
    }

    /**
     * Create pending order and return Stripe Checkout URL (or demo confirm URL).
     *
     * @param array<string, mixed> $data Checkout form fields (email, names, date, template id, …)
     * @param list<int> $addonIds Selected order_addons ids
     * @throws RuntimeException When validation or order creation fails
     * @throws \Throwable Propagated Stripe/checkout errors after marking the order failed
     * @return array{order_code:string,checkout_url:string,demo:bool}
     */
    public function startCheckout(array $data, array $addonIds = []): array
    {
        if ($this->users->where('email', $data['email'])->first()) {
            throw new RuntimeException('Email ini sudah terdaftar. Silakan masuk saja.');
        }

        $template = $this->templates->find($data['invite_template_id']);
        if ($template === null || ! (int) $template['is_active']) {
            throw new RuntimeException('Template yang dipilih tidak ditemukan.');
        }

        if (($data['wedding_date'] ?? '') < date('Y-m-d')) {
            throw new RuntimeException('Tanggal pernikahan harus hari ini atau di masa depan.');
        }

        $addonRows = [];
        $addonTotal = 0;
        if ($addonIds !== []) {
            $found = $this->addons->whereIn('id', $addonIds)->where('is_active', 1)->findAll();
            if (count($found) !== count(array_unique($addonIds))) {
                throw new RuntimeException('Satu atau lebih add-on tidak valid.');
            }
            foreach ($found as $addon) {
                $addonRows[] = $addon;
                $addonTotal += (int) $addon['price_amount'];
            }
        }

        $templateAmount = (int) $template['price_amount'];
        $total          = $templateAmount + $addonTotal;
        $orderCode      = strtoupper(bin2hex(random_bytes(5)));

        $db = db_connect();
        $db->transStart();

        try {
            $orderId = $this->orders->insert([
                'order_code'         => $orderCode,
                'email'              => $data['email'],
                'name'               => $data['name'],
                'groom_name'         => $data['groom_name'],
                'bride_name'         => $data['bride_name'],
                'wedding_date'       => $data['wedding_date'],
                'invite_template_id' => (int) $template['id'],
                'amount_total'       => $total,
                'currency'           => 'idr',
                'status'             => 'pending',
            ], true);

            if (! $orderId) {
                throw new RuntimeException('Tidak dapat membuat pesanan.');
            }

            foreach ($addonRows as $addon) {
                $this->items->insert([
                    'order_id'       => $orderId,
                    'order_addon_id' => (int) $addon['id'],
                    'name'           => $addon['name'],
                    'price_amount'   => (int) $addon['price_amount'],
                ]);
            }

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new RuntimeException('Transaksi pesanan gagal.');
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        $lineItems = [[
            'name'   => 'Template Vows: ' . $template['name'],
            'amount' => $templateAmount,
        ]];
        foreach ($addonRows as $addon) {
            $lineItems[] = [
                'name'   => 'Add-on: ' . $addon['name'],
                'amount' => (int) $addon['price_amount'],
            ];
        }

        if ($this->stripe->isLiveGateway()) {
            try {
                $session = $this->stripe->createCheckoutSession(
                    $lineItems,
                    site_url('order/success') . '?session_id={CHECKOUT_SESSION_ID}',
                    site_url('templates/' . $template['slug'] . '/order'),
                    [
                        'order_code' => $orderCode,
                        'email'      => $data['email'],
                    ]
                );
            } catch (\Throwable $e) {
                $this->orders->update($orderId, ['status' => 'failed']);
                (new AuditService())->log(
                    null,
                    'order',
                    'checkout_failed',
                    'Checkout gagal untuk ' . $orderCode . ': ' . $e->getMessage(),
                    (int) $orderId
                );
                throw $e;
            }

            $this->orders->update($orderId, [
                'stripe_session_id' => $session['id'],
            ]);

            (new AuditService())->log(
                null,
                'order',
                'checkout_started',
                'Checkout Stripe dimulai — ' . $orderCode . ' / ' . $data['email'] . ' / ' . self::formatIdr($total),
                (int) $orderId
            );

            return [
                'order_code'   => $orderCode,
                'checkout_url' => $session['url'],
                'demo'         => false,
            ];
        }

        // Demo gateway: fake session id, confirm locally
        $demoSession = 'demo_' . $orderCode;
        $this->orders->update($orderId, [
            'stripe_session_id' => $demoSession,
        ]);

        (new AuditService())->log(
            null,
            'order',
            'checkout_started',
            'Checkout demo dimulai — ' . $orderCode . ' / ' . $data['email'] . ' / ' . self::formatIdr($total),
            (int) $orderId
        );

        return [
            'order_code'   => $orderCode,
            'checkout_url' => site_url('order/demo-pay/' . $orderCode),
            'demo'         => true,
        ];
    }

    /**
     * Mark paid + create couple account + email credentials (idempotent).
     *
     * @param string $sessionOrCode Stripe session id, demo session, or order code
     * @param string|null $paymentIntent Optional Stripe payment intent id
     * @throws RuntimeException When the order is missing, unpaid, or fulfillment fails
     * @throws \Throwable Re-thrown after rolling back the transaction
     * @return array{order:array,created:bool,login_url:string}
     */
    public function fulfillPaidOrder(string $sessionOrCode, ?string $paymentIntent = null): array
    {
        $order = str_starts_with($sessionOrCode, 'demo_') || ! str_starts_with($sessionOrCode, 'cs_')
            ? ($this->orders->findByCode(str_replace('demo_', '', $sessionOrCode))
                ?? $this->orders->findBySession($sessionOrCode)
                ?? $this->orders->findByCode($sessionOrCode))
            : $this->orders->findBySession($sessionOrCode);

        if ($order === null) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }

        if ($order['status'] === 'fulfilled' && ! empty($order['user_id'])) {
            return [
                'order'     => $order,
                'created'   => false,
                'login_url' => site_url('admin/login'),
            ];
        }

        if ($this->stripe->isLiveGateway() && str_starts_with((string) $order['stripe_session_id'], 'cs_')) {
            $session = $this->stripe->retrieveSession((string) $order['stripe_session_id']);
            if (($session->payment_status ?? '') !== 'paid') {
                throw new RuntimeException('Pembayaran belum selesai.');
            }
            $paymentIntent = $paymentIntent
                ?: StripeService::paymentIntentId($session->payment_intent ?? null);
        }

        $password = $this->generatePassword();
        $db       = db_connect();
        $db->transStart();

        try {
            $userId = $this->users->insert([
                'name'      => $order['name'],
                'email'     => $order['email'],
                'password'  => password_hash($password, PASSWORD_DEFAULT),
                'role'      => 'couple',
                'is_active' => 1,
            ], true);

            if (! $userId) {
                throw new RuntimeException('Tidak dapat membuat akun pasangan.');
            }

            $template = $this->templates->find($order['invite_template_id']);
            $slug     = $this->uniqueSlug($order['groom_name'], $order['bride_name'], $order['wedding_date']);

            $weddingId = $this->weddings->insert([
                'user_id'            => $userId,
                'invite_template_id' => (int) $order['invite_template_id'],
                'theme_key'          => $template['theme_key'] ?? 'garden',
                'is_template'        => 0,
                'payment_status'     => 'paid',
                'is_published'       => 0,
                'slug'               => $slug,
                'groom_name'         => $order['groom_name'],
                'bride_name'         => $order['bride_name'],
                'wedding_date'       => $order['wedding_date'],
                'hero_title'         => $order['groom_name'] . ' & ' . $order['bride_name'],
                'hero_subtitle'      => 'Kami mengundang Anda untuk merayakan cinta kami',
                'story'              => '',
                'cover_image'        => $template['image_url'] ?? null,
                'guest_capacity'     => 120,
            ], true);

            if (! $weddingId) {
                throw new RuntimeException('Tidak dapat membuat data pernikahan.');
            }

            // Copy content from immutable template wedding — couple edits stay on this row only.
            $cloner     = new TemplateCloneService();
            $templateWid = $cloner->resolveTemplateWeddingId((int) $order['invite_template_id']);
            if ($templateWid !== null) {
                $cloner->applyTemplateToWedding($templateWid, (int) $weddingId, [
                    'groom_name'    => $order['groom_name'],
                    'bride_name'    => $order['bride_name'],
                    'wedding_date'  => $order['wedding_date'],
                    'hero_title'    => $order['groom_name'] . ' & ' . $order['bride_name'],
                    'cover_image'   => $template['image_url'] ?? null,
                ]);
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

            $this->payments->insert([
                'wedding_id'            => $weddingId,
                'pricing_plan_id'       => null,
                'amount_label'          => self::formatIdr((int) $order['amount_total']),
                'amount_total'          => (int) $order['amount_total'],
                'status'                => 'paid',
                'method'                => $this->stripe->isLiveGateway() ? 'stripe' : 'stripe_demo',
                'stripe_session_id'     => $order['stripe_session_id'],
                'stripe_payment_intent' => $paymentIntent,
                'paid_at'               => date('Y-m-d H:i:s'),
            ]);

            $this->orders->update($order['id'], [
                'status'                => 'fulfilled',
                'user_id'               => $userId,
                'wedding_id'            => $weddingId,
                'stripe_payment_intent' => $paymentIntent,
                'credentials_sent_at'   => date('Y-m-d H:i:s'),
            ]);

            (new AuditService())->log(
                (int) $weddingId,
                'order',
                'fulfilled',
                'Pesanan ' . $order['order_code'] . ' selesai — akun ' . $order['email'] . ' dibuat',
                (int) $order['id']
            );

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new RuntimeException('Transaksi pemenuhan pesanan gagal.');
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        $loginUrl = site_url('admin/login');
        $this->mail->sendCoupleCredentials([
            'to'           => $order['email'],
            'name'         => $order['name'],
            'email'        => $order['email'],
            'password'     => $password,
            'login_url'    => $loginUrl,
            'couple'       => $order['groom_name'] . ' & ' . $order['bride_name'],
            'wedding_date' => $order['wedding_date'],
            'order_code'   => $order['order_code'],
        ]);

        $order = $this->orders->find($order['id']);

        return [
            'order'     => $order,
            'created'   => true,
            'login_url' => $loginUrl,
        ];
    }

    /**
     * Confirm a demo payment and fulfill the order.
     *
     * @param string $orderCode Public order code
     * @throws RuntimeException When live Stripe is enabled or the order is missing
     * @return array{order:array,created:bool,login_url:string}
     */
    public function confirmDemoPay(string $orderCode): array
    {
        if ($this->stripe->isLiveGateway()) {
            throw new RuntimeException('Mode demo tidak tersedia saat Stripe live aktif.');
        }

        $order = $this->orders->findByCode($orderCode);
        if ($order === null) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }
        if ($order['status'] === 'fulfilled') {
            return $this->fulfillPaidOrder((string) $order['stripe_session_id']);
        }

        $this->orders->update($order['id'], ['status' => 'paid']);

        return $this->fulfillPaidOrder((string) ($order['stripe_session_id'] ?: $orderCode));
    }

    /**
     * Generate a random couple account password.
     *
     * @param int $length Password length
     * @return string
     */
    protected function generatePassword(int $length = 10): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
        $out      = '';
        $max      = strlen($alphabet) - 1;
        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, $max)];
        }

        return $out;
    }

    /**
     * Build a unique wedding slug from couple names and date.
     *
     * @param string $groom Groom name
     * @param string $bride Bride name
     * @param string $weddingDate Wedding date (Y-m-d)
     * @return string
     */
    protected function uniqueSlug(string $groom, string $bride, string $weddingDate): string
    {
        $base = strtolower(preg_replace('/[^a-z0-9]+/i', '-', trim($groom . '-' . $bride)) ?? 'couple');
        $base = trim($base, '-') ?: 'couple';
        $date = date('Ymd', strtotime($weddingDate));
        $slug = $base . '-' . $date;

        $i = 0;
        while ($this->weddings->where('slug', $slug)->first()) {
            $i++;
            $slug = $base . '-' . $date . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
            if ($i > 20) {
                break;
            }
        }

        return $slug;
    }

    /**
     * Format an integer amount as an Indonesian rupiah label.
     *
     * @param int $amount Amount in rupiah major units
     * @return string
     */
    public static function formatIdr(int $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }

    /**
     * Upsert demo template prices and order add-on catalog rows.
     *
     * @return void
     */
    public function seedAddonsAndTemplatePrices(): void
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $prices = [
            'garden-romance' => [299000, 'Nuansa floral lembut, hitung mundur, siap RSVP.', 'Romansa Taman', 'Bunga lembut · hitung mundur'],
            'classic-ivory'  => [349000, 'Tampilan serif editorial dengan timeline acara.', 'Gading Klasik', 'Serif editorial · timeline acara'],
            'modern-dusk'    => [399000, 'Foto penuh layar dengan galeri dan bagian hadiah.', 'Senja Modern', 'Foto penuh · hadiah & RSVP'],
        ];

        foreach ($prices as $slug => [$amount, $desc, $name, $style]) {
            $db->table('invite_templates')->where('slug', $slug)->update([
                'price_amount' => $amount,
                'description'  => $desc,
                'name'         => $name,
                'style'        => $style,
                'updated_at'   => $now,
            ]);
        }

        $addons = [
            [
                'slug'         => 'extra-gallery',
                'name'         => 'Slot galeri ekstra',
                'description'  => 'Tambah 12 slot foto di undangan Anda.',
                'price_amount' => 50000,
                'sort_order'   => 1,
            ],
            [
                'slug'         => 'custom-music',
                'name'         => 'Musik latar kustom',
                'description'  => 'Kami tanamkan lagu pilihan Anda di halaman undangan.',
                'price_amount' => 75000,
                'sort_order'   => 2,
            ],
            [
                'slug'         => 'guest-boost',
                'name'         => 'Peningkatan kapasitas tamu',
                'description'  => 'Lacak hingga 300 tamu di dasbor pasangan.',
                'price_amount' => 50000,
                'sort_order'   => 3,
            ],
            [
                'slug'         => 'priority-support',
                'name'         => 'Dukungan prioritas',
                'description'  => 'Bantuan lebih cepat menjelang minggu pernikahan.',
                'price_amount' => 100000,
                'sort_order'   => 4,
            ],
        ];

        foreach ($addons as $addon) {
            $existing = $db->table('order_addons')->where('slug', $addon['slug'])->get()->getRowArray();
            $row = [
                'name'         => $addon['name'],
                'description'  => $addon['description'],
                'price_amount' => $addon['price_amount'],
                'is_active'    => 1,
                'sort_order'   => $addon['sort_order'],
                'updated_at'   => $now,
            ];
            if ($existing) {
                $db->table('order_addons')->where('id', $existing['id'])->update($row);
            } else {
                $db->table('order_addons')->insert($row + [
                    'slug'       => $addon['slug'],
                    'created_at' => $now,
                ]);
            }
        }

        $this->cache->forgetCatalogs();
    }
}
