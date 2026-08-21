<?php

namespace App\Services;

use App\Models\InviteTemplateModel;
use App\Models\WeddingModel;
use RuntimeException;

/**
 * Owner HQ: create / list / delete marketing invite templates (+ demo wedding).
 */
class OwnerTemplateService
{
    /** @var array<string, string> */
    public const THEME_OPTIONS = [
        'garden'   => 'Garden Romance',
        'ivory'    => 'Classic Ivory',
        'dusk'     => 'Modern Dusk',
        'sakura'   => 'Sakura Soft',
        'midnight' => 'Midnight Luxe',
    ];

    /**
     * Wire template/wedding models and audit logger.
     */
    public function __construct(
        protected InviteTemplateModel $templates = new InviteTemplateModel(),
        protected WeddingModel $weddings = new WeddingModel(),
        protected AuditService $audit = new AuditService(),
        protected AppCacheService $cache = new AppCacheService(),
    ) {
    }

    /**
     * List catalog templates with order/couple counts and asset URLs.
     *
     * @return list<array<string, mixed>>
     */
    public function listAll(): array
    {
        $rows = $this->templates->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->findAll();
        $db   = db_connect();

        foreach ($rows as &$row) {
            $tplId = (int) ($row['id'] ?? 0);
            $row['orders_count'] = $db->table('orders')
                ->where('invite_template_id', $tplId)
                ->countAllResults();
            $row['couples_count'] = $db->table('weddings')
                ->where('invite_template_id', $tplId)
                ->where('is_template', 0)
                ->countAllResults();
            $preview = (string) ($row['preview_path'] ?? '');
            $row['preview_url'] = $preview !== '' ? site_url($preview) : null;
            $cssPath = trim((string) ($row['css_path'] ?? ''));
            $jsPath  = trim((string) ($row['js_path'] ?? ''));
            $row['has_css']   = $cssPath !== '';
            $row['has_js']    = $jsPath !== '';
            $row['css_url']   = $cssPath !== '' ? base_url($cssPath) : null;
            $row['js_url']    = $jsPath !== '' ? base_url($jsPath) : null;
        }
        unset($row);

        return $rows;
    }

    /**
     * Create a marketing template and its demo wedding snapshot.
     *
     * @param array<string, mixed> $input Template form fields
     * @param array{css_path?:string,js_path?:string} $assetPaths Optional CSS/JS public paths
     * @throws RuntimeException When validation or persistence fails
     * @throws \Throwable Re-thrown after rolling back and cleaning assets
     * @return array<string, mixed> Created invite_templates row
     */
    public function create(array $input, array $assetPaths = []): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '') {
            throw new RuntimeException('Nama template wajib diisi.');
        }

        $themeKey = (string) ($input['theme_key'] ?? 'garden');
        if (! array_key_exists($themeKey, self::THEME_OPTIONS)) {
            throw new RuntimeException('Theme tidak valid.');
        }

        $slug = $this->slugify((string) ($input['slug'] ?? ''), $name);
        if ($this->templates->where('slug', $slug)->first()) {
            throw new RuntimeException('Slug template sudah dipakai.');
        }

        $assetService = new TemplateAssetService($this->templates);
        if ($assetPaths === [] || empty($assetPaths['css_path']) || empty($assetPaths['js_path'])) {
            $assetPaths = $assetService->ensureDefaultFiles($slug, $themeKey, true);
        }

        $price = (int) preg_replace('/\D+/', '', (string) ($input['price_amount'] ?? '299000'));
        if ($price < 1000) {
            $price = 299000;
        }

        $style       = trim((string) ($input['style'] ?? '')) ?: self::THEME_OPTIONS[$themeKey];
        $description = trim((string) ($input['description'] ?? '')) ?: ('Template undangan ' . $name);
        $imageUrl    = trim((string) ($input['image_url'] ?? ''))
            ?: demo_image('1606800052052');
        $isActive    = ! empty($input['is_active']) ? 1 : 0;
        $sortOrder   = (int) ($input['sort_order'] ?? 0);
        if ($sortOrder <= 0) {
            $max = $this->templates->selectMax('sort_order')->first();
            $sortOrder = (int) ($max['sort_order'] ?? 0) + 1;
        }

        $now = date('Y-m-d H:i:s');
        $db  = db_connect();
        $db->transStart();

        try {
            $weddingSlug = 'tpl-' . $slug;
            if ($db->table('weddings')->where('slug', $weddingSlug)->countAllResults()) {
                $weddingSlug .= '-' . substr(uniqid('', true), -4);
            }

            $groom = trim((string) ($input['groom_name'] ?? '')) ?: 'Andi Pratama';
            $bride = trim((string) ($input['bride_name'] ?? '')) ?: 'Sari Dewi';
            $date  = trim((string) ($input['wedding_date'] ?? '')) ?: '2026-12-12';

            $db->table('weddings')->insert([
                'user_id'         => null,
                'is_template'     => 1,
                'theme_key'       => $themeKey,
                'payment_status'  => 'paid',
                'is_published'    => 1,
                'published_at'    => $now,
                'slug'            => $weddingSlug,
                'groom_name'      => $groom,
                'bride_name'      => $bride,
                'wedding_date'    => $date,
                'hero_title'      => trim($groom . ' & ' . $bride),
                'hero_subtitle'   => 'We invite you to celebrate our love',
                'cover_image'     => $imageUrl,
                'couple_photo'    => $imageUrl,
                'groom_photo'     => demo_image('1507003211169'),
                'bride_photo'     => demo_image('1494790108377'),
                'groom_bio'       => 'Putra dari keluarga mempelai pria',
                'bride_bio'       => 'Putri dari keluarga mempelai wanita',
                'invite_sections' => json_encode([
                    'opening' => true, 'couple' => true, 'events' => true, 'story' => true,
                    'gallery' => true, 'rsvp' => true, 'gift' => true, 'wishes' => true,
                ], JSON_UNESCAPED_UNICODE),
                'guest_capacity'  => 150,
                'story'           => '',
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
            $weddingId = (int) $db->insertID();

            $db->table('events')->insertBatch([
                [
                    'wedding_id' => $weddingId,
                    'title'      => 'Holy Matrimony',
                    'event_date' => $date,
                    'start_time' => '09:00:00',
                    'end_time'   => '10:30:00',
                    'venue'      => 'Gereja Katedral Jakarta',
                    'address'    => 'Jl. Katedral No.7, Jakarta Pusat',
                    'map_url'    => 'https://maps.google.com/?q=Gereja+Katedral+Jakarta',
                    'sort_order' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'wedding_id' => $weddingId,
                    'title'      => 'Wedding Reception',
                    'event_date' => $date,
                    'start_time' => '18:00:00',
                    'end_time'   => '21:00:00',
                    'venue'      => 'The Ritz-Carlton Ballroom',
                    'address'    => 'Jl. Prof. DR. Satrio Kav. 3, Jakarta',
                    'map_url'    => 'https://maps.google.com/?q=The+Ritz-Carlton+Jakarta',
                    'sort_order' => 2,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);

            $crypt = new BankNumberCrypt();
            $db->table('bank_accounts')->insertBatch([
                [
                    'wedding_id'     => $weddingId,
                    'bank_name'      => 'BCA',
                    'account_name'   => $groom,
                    'account_number' => $crypt->encrypt('1234567890'),
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ],
                [
                    'wedding_id'     => $weddingId,
                    'bank_name'      => 'Mandiri',
                    'account_name'   => $bride,
                    'account_number' => $crypt->encrypt('9876543210'),
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ],
            ]);

            $db->table('wishes')->insertBatch([
                [
                    'wedding_id' => $weddingId,
                    'rsvp_id'    => null,
                    'name'       => 'Budi Santoso',
                    'message'    => 'Selamat menempuh hidup baru! Semoga selalu bahagia.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'wedding_id' => $weddingId,
                    'rsvp_id'    => null,
                    'name'       => 'Rina Wijaya',
                    'message'    => 'Doa terbaik untuk kalian berdua. Semoga samawa.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);

            if ($db->tableExists('wedding_stats')) {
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

            $templateId = $this->templates->insert([
                'slug'                => $slug,
                'name'                => $name,
                'style'               => $style,
                'theme_key'           => $themeKey,
                'image_url'           => $imageUrl,
                'preview_path'        => 'i/' . $weddingSlug,
                'template_wedding_id' => $weddingId,
                'price_amount'        => $price,
                'description'         => $description,
                'css_path'            => (string) ($assetPaths['css_path'] ?? ''),
                'js_path'             => (string) ($assetPaths['js_path'] ?? ''),
                'is_active'           => $isActive,
                'sort_order'          => $sortOrder,
            ], true);

            if (! $templateId) {
                throw new RuntimeException('Gagal menyimpan template.');
            }

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new RuntimeException('Transaksi gagal saat membuat template.');
            }

            $this->audit->log(
                $weddingId,
                'template',
                'created',
                'Template katalog dibuat: ' . $name . ' (/' . $slug . ')',
                (int) $templateId
            );

            $this->cache->forgetCatalogs();
            $this->cache->forgetInviteBySlug($weddingSlug);

            return $this->templates->find((int) $templateId) ?? [];
        } catch (\Throwable $e) {
            $db->transRollback();
            $assetService->deleteAssetsForSlug($slug);
            throw $e;
        }
    }

    /**
     * Fetch one catalog template by id.
     *
     * @param int $templateId invite_templates.id
     * @throws RuntimeException When the template is missing
     * @return array<string, mixed>
     */
    public function find(int $templateId): array
    {
        $row = $this->templates->find($templateId);
        if ($row === null) {
            throw new RuntimeException('Template tidak ditemukan.');
        }

        return $row;
    }

    /**
     * Update catalog template metadata and optional asset paths.
     *
     * @param int $templateId invite_templates.id
     * @param array<string, mixed> $input Template form fields
     * @param array{css_path?:string,js_path?:string} $assetPaths Optional CSS/JS public paths
     * @throws RuntimeException When the template is missing or input is invalid
     * @return void
     */
    public function update(int $templateId, array $input, array $assetPaths = []): void
    {
        $row = $this->templates->find($templateId);
        if ($row === null) {
            throw new RuntimeException('Template tidak ditemukan.');
        }

        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '') {
            throw new RuntimeException('Nama template wajib diisi.');
        }

        $themeKey = (string) ($input['theme_key'] ?? ($row['theme_key'] ?? 'garden'));
        if (! array_key_exists($themeKey, self::THEME_OPTIONS)) {
            throw new RuntimeException('Theme tidak valid.');
        }

        $price = (int) preg_replace('/\D+/', '', (string) ($input['price_amount'] ?? ($row['price_amount'] ?? '299000')));
        if ($price < 1000) {
            $price = (int) ($row['price_amount'] ?? 299000);
        }

        $payload = [
            'name'         => $name,
            'theme_key'    => $themeKey,
            'style'        => trim((string) ($input['style'] ?? '')) ?: (string) ($row['style'] ?? self::THEME_OPTIONS[$themeKey]),
            'description'  => trim((string) ($input['description'] ?? '')) ?: (string) ($row['description'] ?? ''),
            'price_amount' => $price,
            'is_active'    => ! empty($input['is_active']) ? 1 : 0,
        ];

        $imageUrl = trim((string) ($input['image_url'] ?? ''));
        if ($imageUrl !== '') {
            $payload['image_url'] = $imageUrl;
        }

        if (! empty($assetPaths['css_path'])) {
            $payload['css_path'] = (string) $assetPaths['css_path'];
        }
        if (! empty($assetPaths['js_path'])) {
            $payload['js_path'] = (string) $assetPaths['js_path'];
        }

        $this->templates->update($templateId, $payload);

        $weddingId = (int) ($row['template_wedding_id'] ?? 0);
        if ($weddingId > 0) {
            $weddingPatch = ['updated_at' => date('Y-m-d H:i:s')];
            if ($themeKey !== (string) ($row['theme_key'] ?? '')) {
                $weddingPatch['theme_key'] = $themeKey;
            }
            if ($imageUrl !== '') {
                $weddingPatch['cover_image'] = $imageUrl;
            }
            if (count($weddingPatch) > 1) {
                db_connect()->table('weddings')->where('id', $weddingId)->update($weddingPatch);
            }
        }

        $this->audit->log(
            $weddingId > 0 ? $weddingId : null,
            'template',
            'updated',
            'Template katalog diperbarui: ' . $name,
            $templateId
        );

        $this->cache->forgetCatalogs();
        if ($weddingId > 0) {
            $this->cache->forgetInviteByWeddingId($weddingId);
        }
    }

    /**
     * Delete a catalog template when unused by couples or orders.
     *
     * @param int $templateId invite_templates.id
     * @throws RuntimeException When the template is missing, in use, or deletion fails
     * @return void
     */
    public function delete(int $templateId): void
    {
        $row = $this->templates->find($templateId);
        if ($row === null) {
            throw new RuntimeException('Template tidak ditemukan.');
        }

        $db = db_connect();
        $couples = $db->table('weddings')
            ->where('invite_template_id', $templateId)
            ->where('is_template', 0)
            ->countAllResults();
        if ($couples > 0) {
            throw new RuntimeException('Template masih dipakai ' . $couples . ' undangan pasangan. Nonaktifkan saja, atau pindahkan pasangan dulu.');
        }

        $orders = $db->table('orders')->where('invite_template_id', $templateId)->countAllResults();
        if ($orders > 0) {
            throw new RuntimeException('Template masih terikat ' . $orders . ' pesanan. Tidak bisa dihapus.');
        }

        $weddingId = (int) ($row['template_wedding_id'] ?? 0);
        $now       = date('Y-m-d H:i:s');
        $slug      = (string) ($row['slug'] ?? '');

        $db->transStart();

        $db->table('weddings')
            ->where('invite_template_id', $templateId)
            ->update(['invite_template_id' => null, 'updated_at' => $now]);

        $this->templates->delete($templateId);

        if ($weddingId > 0) {
            $wedding = $db->table('weddings')->where('id', $weddingId)->get()->getRowArray();
            $stillLinked = $db->table('invite_templates')
                ->where('template_wedding_id', $weddingId)
                ->countAllResults();
            $cloneCount = $db->table('weddings')
                ->where('cloned_from_wedding_id', $weddingId)
                ->countAllResults();

            if (
                $wedding
                && (int) ($wedding['is_template'] ?? 0) === 1
                && $stillLinked === 0
                && $cloneCount === 0
            ) {
                $db->table('weddings')->where('id', $weddingId)->delete();
            }
        }

        $db->transComplete();
        if ($db->transStatus() === false) {
            throw new RuntimeException('Gagal menghapus template.');
        }

        if ($slug !== '') {
            (new TemplateAssetService($this->templates))->deleteAssetsForSlug($slug);
        }

        $this->audit->log(
            $weddingId > 0 ? $weddingId : null,
            'template',
            'deleted',
            'Template katalog dihapus: ' . ($row['name'] ?? '') . ' (/' . ($row['slug'] ?? '') . ')',
            $templateId
        );

        $this->cache->forgetCatalogs();
        if ($weddingId > 0) {
            $this->cache->forgetInviteByWeddingId($weddingId);
        }
        $preview = (string) ($row['preview_path'] ?? '');
        if (str_starts_with($preview, 'i/')) {
            $this->cache->forgetInviteBySlug(substr($preview, 2));
        }
    }

    /**
     * Toggle the is_active flag for a catalog template.
     *
     * @param int $templateId invite_templates.id
     * @throws RuntimeException When the template is missing
     * @return void
     */
    public function toggleActive(int $templateId): void
    {
        $row = $this->templates->find($templateId);
        if ($row === null) {
            throw new RuntimeException('Template tidak ditemukan.');
        }

        $next = ((int) ($row['is_active'] ?? 0) === 1) ? 0 : 1;
        $this->templates->update($templateId, ['is_active' => $next]);

        $this->audit->log(
            (int) ($row['template_wedding_id'] ?? 0) ?: null,
            'template',
            $next ? 'activated' : 'deactivated',
            'Template ' . ($row['name'] ?? '') . ' ' . ($next ? 'diaktifkan' : 'dinonaktifkan'),
            $templateId
        );

        $this->cache->forgetCatalogs();
    }

    /**
     * Build a URL-safe slug from input or a fallback name.
     *
     * @param string $slug Preferred slug (may be empty)
     * @param string $fallbackName Name used when slug is empty
     * @return string
     */
    protected function slugify(string $slug, string $fallbackName): string
    {
        $base = $slug !== '' ? $slug : $fallbackName;
        $base = strtolower(trim($base));
        $base = preg_replace('/[^a-z0-9]+/i', '-', $base) ?? '';
        $base = trim($base, '-');
        if ($base === '') {
            $base = 'template-' . substr(uniqid('', true), -6);
        }

        return $base;
    }

    /**
     * Build a short "First & First" couple label.
     *
     * @param string $groom Groom full name
     * @param string $bride Bride full name
     * @return string
     */
    protected function shortCouple(string $groom, string $bride): string
    {
        $g = explode(' ', trim($groom))[0] ?? $groom;
        $b = explode(' ', trim($bride))[0] ?? $bride;

        return trim($g . ' & ' . $b);
    }
}

