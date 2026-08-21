<?php

namespace App\Services;

use App\Models\InviteTemplateModel;
use App\Models\MarketingReviewModel;
use App\Models\PricingPlanFeatureModel;
use App\Models\PricingPlanModel;
use App\Models\WeddingModel;
use RuntimeException;

/**
 * Builds the public marketing catalog and seeds demo templates, plans, and reviews.
 */
class MarketingService
{
    /**
     * Wire marketing catalog models (templates, plans, reviews).
     */
    public function __construct(
        protected InviteTemplateModel $templates = new InviteTemplateModel(),
        protected PricingPlanModel $plans = new PricingPlanModel(),
        protected PricingPlanFeatureModel $features = new PricingPlanFeatureModel(),
        protected WeddingModel $weddings = new WeddingModel(),
        protected MarketingReviewModel $reviews = new MarketingReviewModel(),
        protected AppCacheService $cache = new AppCacheService(),
    ) {
    }

    /**
     * Homepage catalog from DB (templates + plans with features).
     * Cached in Redis — catalog changes infrequently relative to homepage traffic.
     *
     * @return array{
     *   templates:list<array<string,mixed>>,
     *   plans:list<array<string,mixed>>,
     *   reviews:list<array<string,mixed>>,
     *   demoInvite:string
     * }
     */
    public function getHomeCatalog(): array
    {
        return $this->cache->rememberHomeCatalog(fn (): array => $this->buildHomeCatalog());
    }

    /**
     * Build homepage catalog from the database (uncached).
     *
     * @return array{
     *   templates:list<array<string,mixed>>,
     *   plans:list<array<string,mixed>>,
     *   reviews:list<array<string,mixed>>,
     *   demoInvite:string
     * }
     */
    protected function buildHomeCatalog(): array
    {
        $templates = array_map(function (array $row): array {
            $parts   = explode('#', (string) ($row['preview_path'] ?? ''), 2);
            $preview = site_url(ltrim($parts[0], '/')) . '?kpd=' . rawurlencode('Bapak Budi');
            if (isset($parts[1]) && $parts[1] !== '') {
                $preview .= '#' . $parts[1];
            }

            $couple = (string) ($row['name'] ?? 'Demo');
            $weddingId = (int) ($row['template_wedding_id'] ?? 0);
            if ($weddingId > 0) {
                $wedding = $this->weddings->find($weddingId);
                if ($wedding !== null) {
                    $couple = trim((string) ($wedding->hero_title ?: $wedding->coupleName()));
                }
            }

            return [
                'slug'    => $row['slug'],
                'name'    => $row['name'],
                'couple'  => $couple !== '' ? $couple : $row['name'],
                'style'   => $row['style'],
                'image'   => $row['image_url'],
                'preview' => $preview,
            ];
        }, $this->templates->activeOrdered());

        $plans = [];
        foreach ($this->plans->activeOrdered() as $plan) {
            $featureRows = $this->features->forPlan((int) $plan['id']);
            $plans[] = [
                'id'       => (int) $plan['id'],
                'name'     => $plan['name'],
                'price'    => $plan['price_label'],
                'period'   => $plan['period_label'],
                'featured' => (bool) $plan['is_featured'],
                'features' => array_column($featureRows, 'feature_text'),
            ];
        }

        $demo = $this->weddings->firstDemoLive();
        $demoSlug = $demo?->slug ?? 'andi-sari';

        $reviews = array_map(static function (array $row): array {
            return [
                'couple'   => (string) ($row['couple_name'] ?? ''),
                'location' => (string) ($row['location'] ?? ''),
                'quote'    => (string) ($row['quote'] ?? ''),
                'rating'   => max(1, min(5, (int) ($row['rating'] ?? 5))),
                'avatar'   => (string) ($row['avatar_url'] ?? ''),
            ];
        }, $this->reviews->activeOrdered());

        return [
            'templates'  => $templates,
            'plans'      => $plans,
            'reviews'    => $reviews,
            'demoInvite' => site_url('i/' . $demoSlug) . '?kpd=' . rawurlencode('Bapak Budi'),
        ];
    }

    /**
     * Seed / refresh marketing catalog (Indonesian copy).
     * Upserts templates by slug and pricing plans by sort order — safe with existing FKs.
     *
     * @param bool $replace Kept for seeder compatibility; always upserts in place
     * @throws RuntimeException When plan/feature inserts or the transaction fail
     * @throws \Throwable Re-thrown after rolling back the transaction
     * @return void
     */
    public function seedDummyCatalog(bool $replace = true): void
    {
        $db = db_connect();
        $db->transStart();

        try {
            $now = date('Y-m-d H:i:s');
            $this->seedDistinctTemplates($db, $now);
            $this->seedReviews($db, $now);

            (new OrderService())->seedAddonsAndTemplatePrices();

            $plans = [
                [
                    'name'         => 'Pemula',
                    'price_label'  => '149.000',
                    'period_label' => 'satu pernikahan',
                    'is_featured'  => 0,
                    'features'     => [
                        '1 desain undangan',
                        'RSVP & buku tamu',
                        'Hingga 50 tamu terlacak',
                        'Analitik dasar',
                    ],
                ],
                [
                    'name'         => 'Terkasih',
                    'price_label'  => '299.000',
                    'period_label' => 'satu pernikahan',
                    'is_featured'  => 1,
                    'features'     => [
                        'Template premium',
                        'RSVP & kelola tamu',
                        'Hingga 200 tamu',
                        'Dasbor admin & laporan',
                        'Dukungan prioritas',
                    ],
                ],
                [
                    'name'         => 'Abadi',
                    'price_label'  => '499.000',
                    'period_label' => 'satu pernikahan',
                    'is_featured'  => 0,
                    'features'     => [
                        'Semua fitur Terkasih',
                        'Perapian teks khusus',
                        'Tamu tanpa batas',
                        'Slot galeri ekstra',
                        '1 sesi revisi',
                    ],
                ],
            ];

            $existingPlans = $db->table('pricing_plans')->orderBy('sort_order', 'ASC')->get()->getResultArray();

            foreach ($plans as $index => $plan) {
                $sortOrder = $index + 1;
                $planData  = [
                    'name'         => $plan['name'],
                    'price_label'  => $plan['price_label'],
                    'period_label' => $plan['period_label'],
                    'is_featured'  => $plan['is_featured'],
                    'is_active'    => 1,
                    'sort_order'   => $sortOrder,
                    'updated_at'   => $now,
                ];

                if (isset($existingPlans[$index])) {
                    $planId = (int) $existingPlans[$index]['id'];
                    $db->table('pricing_plans')->where('id', $planId)->update($planData);
                } else {
                    $planId = $this->plans->insert($planData + ['created_at' => $now], true);
                    if (! $planId) {
                        throw new RuntimeException('Gagal menyimpan paket harga: ' . $plan['name']);
                    }
                }

                $db->table('pricing_plan_features')->where('pricing_plan_id', $planId)->delete();

                $featureBatch = [];
                foreach ($plan['features'] as $fIndex => $text) {
                    $featureBatch[] = [
                        'pricing_plan_id' => $planId,
                        'feature_text'    => $text,
                        'sort_order'      => $fIndex + 1,
                        'created_at'      => $now,
                        'updated_at'      => $now,
                    ];
                }

                if ($featureBatch !== [] && ! $db->table('pricing_plan_features')->insertBatch($featureBatch)) {
                    throw new RuntimeException('Gagal menyimpan fitur paket: ' . $plan['name']);
                }
            }

            (new AuditService())->log(
                null,
                'marketing',
                'seed_catalog',
                'Katalog pemasaran diperbarui (Bahasa Indonesia)'
            );

            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new RuntimeException('Transaksi katalog pemasaran gagal.');
            }

            $this->cache->forgetCatalogs();
            $this->forgetTemplateInviteCaches();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Drop Redis invite shells for all marketing template weddings.
     */
    protected function forgetTemplateInviteCaches(): void
    {
        $rows = db_connect()->table('weddings')
            ->select('slug')
            ->where('is_template', 1)
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            $this->cache->forgetInviteBySlug((string) ($row['slug'] ?? ''));
        }
    }

    /**
     * Create/update distinct immutable template weddings + catalog cards.
     * Each theme has its own wedding content so couple clones stay unique.
     *
     * @param \CodeIgniter\Database\BaseConnection $db Database connection
     * @param string $now Timestamp used for created_at / updated_at
     * @return void
     */
    protected function seedDistinctTemplates($db, string $now): void
    {
        $defs = [
            [
                'catalog_slug' => 'garden-romance',
                'theme_key'    => 'garden',
                'name'         => 'Romansa Taman',
                'style'        => 'Hijau hutan · aksen emas',
                'image_url'    => demo_image('1606800052052'),
                'price'        => 299000,
                'description'  => 'Nuansa floral lembut dengan hijau hutan dan aksen emas.',
                'sort'         => 1,
                'wedding'      => [
                    'slug'          => 'tpl-garden-romance',
                    'groom_name'    => 'Andi Pratama',
                    'bride_name'    => 'Sari Dewi',
                    'wedding_date'  => '2026-12-12',
                    'hero_title'    => 'Andi Pratama & Sari Dewi',
                    'hero_subtitle' => 'We invite you to celebrate our love',
                    'cover_image'   => demo_image('1606800052052'),
                    'couple_photo'  => demo_image('1563808599481'),
                    'groom_photo'   => demo_image('1507003211169'),
                    'bride_photo'   => demo_image('1494790108377'),
                    'groom_bio'     => 'Putra dari Bapak Hendra & Ibu Lestari',
                    'bride_bio'     => 'Putri dari Bapak Sutrisno & Ibu Ratna',
                ],
                'stories' => [
                    ['year' => '2019', 'body' => 'Pertemuan di kafe Jakarta yang berubah menjadi weekend penuh tawa.'],
                    ['year' => '2024', 'body' => 'Melamar di taman kota — dan kami siap menyambut hari bahagia.'],
                ],
                'events' => [
                    ['title' => 'Holy Matrimony', 'venue' => 'Gereja Katedral Jakarta', 'address' => 'Jl. Katedral No.7, Jakarta Pusat', 'start' => '09:00:00', 'end' => '10:30:00'],
                    ['title' => 'Wedding Reception', 'venue' => 'The Ritz-Carlton Ballroom', 'address' => 'Jl. Prof. DR. Satrio Kav. 3, Jakarta', 'start' => '18:00:00', 'end' => '21:00:00'],
                ],
                'banks' => [
                    ['bank_name' => 'BCA', 'account_name' => 'Andi Pratama', 'account_number' => '1234567890'],
                    ['bank_name' => 'Mandiri', 'account_name' => 'Sari Dewi', 'account_number' => '9876543210'],
                ],
                'wishes' => [
                    ['name' => 'Budi Santoso', 'message' => 'Selamat menempuh hidup baru, Andi & Sari! Semoga selalu dilimpahi kebahagiaan.'],
                    ['name' => 'Rina Wijaya', 'message' => 'Doa terbaik untuk kalian berdua. Semoga samawa sampai akhir hayat.'],
                    ['name' => 'Farah Putri', 'message' => 'Turut bahagia atas pernikahan kalian. Semoga rumah tangga selalu penuh kasih dan berkah.'],
                    ['name' => 'Dimas Nugroho', 'message' => 'Congratulations! Semoga cinta kalian tumbuh semakin indah setiap hari.'],
                ],
            ],
            [
                'catalog_slug' => 'classic-ivory',
                'theme_key'    => 'ivory',
                'name'         => 'Gading Klasik',
                'style'        => 'Layout editorial · krem klasik',
                'image_url'    => demo_image('1465495976277'),
                'price'        => 349000,
                'description'  => 'Layout majalah: rail kiri + konten kanan (bukan frame HP).',
                'sort'         => 2,
                'wedding'      => [
                    'slug'          => 'tpl-classic-ivory',
                    'groom_name'    => 'Raka Mahendra',
                    'bride_name'    => 'Nadia Putri',
                    'wedding_date'  => '2027-03-21',
                    'hero_title'    => 'Raka Mahendra & Nadia Putri',
                    'hero_subtitle' => 'An intimate celebration of forever',
                    'cover_image'   => demo_image('1465495976277'),
                    'couple_photo'  => demo_image('1511285560929'),
                    'groom_photo'   => demo_image('1500648767791'),
                    'bride_photo'   => demo_image('1438761681033'),
                    'groom_bio'     => 'Putra dari Keluarga Mahendra',
                    'bride_bio'     => 'Putri dari Keluarga Putri',
                ],
                'stories' => [
                    ['year' => '2018', 'body' => 'Bertemu di perpustakaan kampus — diskusi buku berubah menjadi janji seumur hidup.'],
                    ['year' => '2025', 'body' => 'Pertunangan sederhana di rumah keluarga, dikelilingi orang terkasih.'],
                ],
                'events' => [
                    ['title' => 'Pemberkatan', 'venue' => 'Gedung Arsip Nasional', 'start' => '10:00:00', 'end' => '11:30:00'],
                    ['title' => 'Dinner Reception', 'venue' => 'Hotel Indonesia Kempinski', 'start' => '19:00:00', 'end' => '22:00:00'],
                ],
            ],
            [
                'catalog_slug' => 'modern-dusk',
                'theme_key'    => 'dusk',
                'name'         => 'Senja Modern',
                'style'        => 'Layout sinematik · full bleed',
                'image_url'    => demo_image('1522673607200'),
                'price'        => 399000,
                'description'  => 'Layout sinematik: hero layar penuh + strip film galeri.',
                'sort'         => 3,
                'wedding'      => [
                    'slug'          => 'tpl-modern-dusk',
                    'groom_name'    => 'Dimas Ardi',
                    'bride_name'    => 'Luna Ayu',
                    'wedding_date'  => '2027-06-05',
                    'hero_title'    => 'Dimas Ardi & Luna Ayu',
                    'hero_subtitle' => 'Under the dusk, forever begins',
                    'cover_image'   => demo_image('1522673607200'),
                    'couple_photo'  => demo_image('1606800052052'),
                    'groom_photo'   => demo_image('1472099645785'),
                    'bride_photo'   => demo_image('1544005313'),
                    'groom_bio'     => 'Putra dari Bapak Ardiansyah',
                    'bride_bio'     => 'Putri dari Ibu Ayuningtyas',
                ],
                'stories' => [
                    ['year' => '2020', 'body' => 'Kenalan lewat proyek fotografi — golden hour menjadi ritual kami.'],
                    ['year' => '2026', 'body' => 'Lamaran di rooftop saat matahari terbenam.'],
                ],
                'events' => [
                    ['title' => 'Holy Matrimony', 'venue' => 'Chapel on the Hill', 'start' => '16:00:00', 'end' => '17:30:00'],
                    ['title' => 'After Party', 'venue' => 'Sky Lounge Senayan', 'start' => '19:30:00', 'end' => '23:00:00'],
                ],
            ],
            [
                'catalog_slug' => 'sakura-soft',
                'theme_key'    => 'sakura',
                'name'         => 'Sakura Lembut',
                'style'        => 'Layout timeline · soft pink',
                'image_url'    => demo_image('1520854221256'),
                'price'        => 329000,
                'description'  => 'Layout timeline: cerita dulu, lalu mempelai & acara.',
                'sort'         => 4,
                'wedding'      => [
                    'slug'          => 'tpl-sakura-soft',
                    'groom_name'    => 'Kenji Wibowo',
                    'bride_name'    => 'Maya Sakura',
                    'wedding_date'  => '2027-04-18',
                    'hero_title'    => 'Kenji Wibowo & Maya Sakura',
                    'hero_subtitle' => 'Blooming into forever, together',
                    'cover_image'   => demo_image('1520854221256'),
                    'couple_photo'  => demo_image('1583939003579'),
                    'groom_photo'   => demo_image('1506794778202'),
                    'bride_photo'   => demo_image('1534528741775'),
                    'groom_bio'     => 'Putra dari Keluarga Wibowo',
                    'bride_bio'     => 'Putri dari Keluarga Sakura',
                ],
                'stories' => [
                    ['year' => '2021', 'body' => 'Musim semi di Kebun Raya — bunga sakura menjadi saksi awal kisah kami.'],
                    ['year' => '2026', 'body' => 'Janji di bawah pohon sakura buatan di halaman rumah.'],
                ],
                'events' => [
                    ['title' => 'Tea Ceremony', 'venue' => 'Taman Menteng', 'start' => '08:00:00', 'end' => '09:30:00'],
                    ['title' => 'Resepsi Garden', 'venue' => 'Shangri-La Ballroom', 'start' => '18:00:00', 'end' => '21:00:00'],
                ],
            ],
            [
                'catalog_slug' => 'midnight-luxe',
                'theme_key'    => 'midnight',
                'name'         => 'Midnight Luxe',
                'style'        => 'Layout minimal · black tie',
                'image_url'    => demo_image('1519225421980'),
                'price'        => 449000,
                'description'  => 'Layout minimal hitam: tipografi besar, tanpa sampul HP.',
                'sort'         => 5,
                'wedding'      => [
                    'slug'          => 'tpl-midnight-luxe',
                    'groom_name'    => 'Adrian Cole',
                    'bride_name'    => 'Elena Voss',
                    'wedding_date'  => '2027-09-11',
                    'hero_title'    => 'Adrian Cole & Elena Voss',
                    'hero_subtitle' => 'A black-tie evening of love',
                    'cover_image'   => demo_image('1519225421980'),
                    'couple_photo'  => demo_image('1591604466107'),
                    'groom_photo'   => demo_image('1519085360753'),
                    'bride_photo'   => demo_image('1524504388940'),
                    'groom_bio'     => 'Son of the Cole Family',
                    'bride_bio'     => 'Daughter of the Voss Family',
                ],
                'stories' => [
                    ['year' => '2017', 'body' => 'Met at a gallery opening — art became our common language.'],
                    ['year' => '2025', 'body' => 'A candlelit proposal in a private dining room downtown.'],
                ],
                'events' => [
                    ['title' => 'Ceremony', 'venue' => 'Grand Ballroom Menteng', 'start' => '17:00:00', 'end' => '18:00:00'],
                    ['title' => 'Black-Tie Reception', 'venue' => 'The St. Regis Jakarta', 'start' => '19:00:00', 'end' => '23:30:00'],
                ],
            ],
        ];

        $sections = json_encode([
            'opening' => true, 'couple' => true, 'events' => true, 'story' => true,
            'gallery' => true, 'rsvp' => true, 'gift' => true, 'wishes' => true,
        ], JSON_UNESCAPED_UNICODE);

        foreach ($defs as $def) {
            $w = $def['wedding'];
            $existing = $db->table('weddings')->where('slug', $w['slug'])->get()->getRowArray();

            $weddingPayload = [
                'user_id'         => null,
                'is_template'     => 1,
                'theme_key'       => $def['theme_key'],
                'payment_status'  => 'paid',
                'is_published'    => 1,
                'published_at'    => $now,
                'slug'            => $w['slug'],
                'groom_name'      => $w['groom_name'],
                'bride_name'      => $w['bride_name'],
                'wedding_date'    => $w['wedding_date'],
                'hero_title'      => $w['hero_title'],
                'hero_subtitle'   => $w['hero_subtitle'],
                'cover_image'     => $w['cover_image'],
                'couple_photo'    => $w['couple_photo'],
                'groom_photo'     => $w['groom_photo'],
                'bride_photo'     => $w['bride_photo'],
                'groom_bio'       => $w['groom_bio'],
                'bride_bio'       => $w['bride_bio'],
                'invite_sections' => $sections,
                'guest_capacity'  => 150,
                'updated_at'      => $now,
            ];

            if ($existing) {
                $weddingId = (int) $existing['id'];
                $db->table('weddings')->where('id', $weddingId)->update($weddingPayload);
            } else {
                $db->table('weddings')->insert($weddingPayload + [
                    'created_at' => $now,
                    'story'      => '',
                ]);
                $weddingId = (int) $db->insertID();
            }

            // Refresh children for a clean template snapshot
            foreach (['events', 'love_stories', 'galleries', 'bank_accounts', 'wishes'] as $table) {
                if ($db->tableExists($table)) {
                    $db->table($table)->where('wedding_id', $weddingId)->delete();
                }
            }

            foreach ($def['events'] as $i => $ev) {
                $db->table('events')->insert([
                    'wedding_id' => $weddingId,
                    'title'      => $ev['title'],
                    'event_date' => $w['wedding_date'],
                    'start_time' => $ev['start'],
                    'end_time'   => $ev['end'],
                    'venue'      => $ev['venue'],
                    'address'    => $ev['address'] ?? 'Jakarta, Indonesia',
                    'map_url'    => 'https://maps.google.com/?q=' . rawurlencode($ev['venue']),
                    'sort_order' => $i + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            foreach ($def['stories'] as $i => $st) {
                $db->table('love_stories')->insert([
                    'wedding_id' => $weddingId,
                    'year'       => $st['year'],
                    'body'       => $st['body'],
                    'photo_url'  => $w['cover_image'],
                    'sort_order' => $i,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $galleryImgs = [$w['cover_image'], $w['couple_photo'], $w['groom_photo'], $w['bride_photo']];
            foreach ($galleryImgs as $i => $img) {
                $db->table('galleries')->insert([
                    'wedding_id' => $weddingId,
                    'image_url'  => $img,
                    'caption'    => null,
                    'sort_order' => $i + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $crypt = new BankNumberCrypt();
            $banks = $def['banks'] ?? [
                ['bank_name' => 'BCA', 'account_name' => $w['groom_name'], 'account_number' => '1234567890'],
                ['bank_name' => 'Mandiri', 'account_name' => $w['bride_name'], 'account_number' => '9876543210'],
            ];
            foreach ($banks as $bank) {
                $db->table('bank_accounts')->insert([
                    'wedding_id'     => $weddingId,
                    'bank_name'      => $bank['bank_name'],
                    'account_name'   => $bank['account_name'],
                    'account_number' => $crypt->encrypt((string) $bank['account_number']),
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
            }

            $wishes = $def['wishes'] ?? [
                ['name' => 'Budi Santoso', 'message' => 'Selamat menempuh hidup baru! Semoga selalu bahagia dan saling melengkapi.'],
                ['name' => 'Rina Wijaya', 'message' => 'Doa terbaik untuk kalian berdua. Semoga samawa sampai maut memisahkan.'],
                ['name' => 'Andi Wijaya', 'message' => 'Turut berbahagia. Semoga rumah tangga kalian penuh berkah dan kasih.'],
            ];
            foreach ($wishes as $wish) {
                $db->table('wishes')->insert([
                    'wedding_id' => $weddingId,
                    'rsvp_id'    => null,
                    'name'       => $wish['name'],
                    'message'    => $wish['message'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            if (! $db->table('wedding_stats')->where('wedding_id', $weddingId)->countAllResults()) {
                $db->table('wedding_stats')->insert([
                    'wedding_id'          => $weddingId,
                    'rsvp_yes_count'      => 0,
                    'rsvp_no_count'       => 0,
                    'rsvp_maybe_count'    => 0,
                    'seats_reserved'      => 0,
                    'gifts_confirmed_sum' => 0,
                    'updated_at'          => $now,
                ]);
            }

            $catalog = [
                'slug'                => $def['catalog_slug'],
                'name'                => $def['name'],
                'style'               => $def['style'],
                'theme_key'           => $def['theme_key'],
                'image_url'           => $def['image_url'],
                'preview_path'        => 'i/' . $w['slug'],
                'template_wedding_id' => $weddingId,
                'price_amount'        => $def['price'],
                'description'         => $def['description'],
                'is_active'           => 1,
                'sort_order'          => $def['sort'],
                'updated_at'          => $now,
            ];

            $existingTpl = $db->table('invite_templates')->where('slug', $def['catalog_slug'])->get()->getRowArray();
            if ($existingTpl) {
                $db->table('invite_templates')->where('id', (int) $existingTpl['id'])->update($catalog);
            } else {
                $db->table('invite_templates')->insert($catalog + ['created_at' => $now]);
            }
        }

        // Persist theme CSS/JS into invite_templates for DB-backed serving
        (new TemplateAssetService())->seedAllFromFiles(true);

        // Keep legacy andi-sari as garden alias if it still exists as template
        $legacy = $db->table('weddings')->where('slug', 'andi-sari')->where('is_template', 1)->get()->getRowArray();
        if ($legacy) {
            $db->table('weddings')->where('id', (int) $legacy['id'])->update([
                'theme_key'    => 'garden',
                'cover_image'  => demo_image('1606800052052'),
                'couple_photo' => demo_image('1563808599481'),
                'updated_at'   => $now,
            ]);
        }
    }
    /**
     * Happy-couple testimonials for the marketing carousel.
     *
     * @param \CodeIgniter\Database\BaseConnection $db Database connection
     * @param string $now Timestamp used for created_at / updated_at
     * @return void
     */
    protected function seedReviews($db, string $now): void
    {
        if (! $db->tableExists('marketing_reviews')) {
            return;
        }

        $samples = [
            [
                'couple_name' => 'Raka & Nadine',
                'location'    => 'Jakarta',
                'quote'       => 'Tamu kami langsung paham alurnya. RSVP masuk rapi, dan undangan terasa hangat seperti undangan cetak.',
                'rating'      => 5,
                'avatar_url'  => demo_image('1522673607200'),
                'sort_order'  => 1,
            ],
            [
                'couple_name' => 'Dimas & Alya',
                'location'    => 'Bandung',
                'quote'       => 'Kami edit isi undangan dari dasbor tanpa ribet. Musik, galeri, dan cerita cinta semuanya pas.',
                'rating'      => 5,
                'avatar_url'  => demo_image('1511285560929'),
                'sort_order'  => 2,
            ],
            [
                'couple_name' => 'Farhan & Sinta',
                'location'    => 'Surabaya',
                'quote'       => 'Bagikan satu tautan ke WhatsApp, langsung siap. Keluarga besar kami suka desainnya yang elegan.',
                'rating'      => 5,
                'avatar_url'  => demo_image('1606800052052'),
                'sort_order'  => 3,
            ],
            [
                'couple_name' => 'Yoga & Melati',
                'location'    => 'Bali',
                'quote'       => 'Suasananya romantis banget. Tamu bisa konfirmasi hadir dengan mudah, kami tinggal pantau dari dasbor.',
                'rating'      => 5,
                'avatar_url'  => demo_image('1583939003579'),
                'sort_order'  => 4,
            ],
            [
                'couple_name' => 'Bimo & Kirana',
                'location'    => 'Yogyakarta',
                'quote'       => 'Proses pesan sampai undangan live cepat. Support WhatsApp-nya juga responsif saat kami tanya.',
                'rating'      => 5,
                'avatar_url'  => demo_image('1519741497674'),
                'sort_order'  => 5,
            ],
            [
                'couple_name' => 'Ardi & Putri',
                'location'    => 'Medan',
                'quote'       => 'Undangan digital yang tetap terasa personal. Teman-teman kami bilang tampilannya cantik dan mudah dibuka.',
                'rating'      => 5,
                'avatar_url'  => demo_image('1465495976277'),
                'sort_order'  => 6,
            ],
        ];

        foreach ($samples as $sample) {
            $existing = $db->table('marketing_reviews')
                ->where('couple_name', $sample['couple_name'])
                ->get()
                ->getRowArray();

            $payload = $sample + [
                'is_active'  => 1,
                'updated_at' => $now,
            ];

            if ($existing) {
                $db->table('marketing_reviews')->where('id', (int) $existing['id'])->update($payload);
            } else {
                $db->table('marketing_reviews')->insert($payload + ['created_at' => $now]);
            }
        }
    }
}
