<?php

namespace App\Services;

use CodeIgniter\Pager\Pager;

/**
 * Platform activity log — written by services, browsed from the owner dashboard.
 */
class AuditService
{
    public const PER_PAGE = 20;

    /** Entities shown on the owner activity feed (excludes seed/noise). */
    public const TRACKED_ENTITIES = [
        'order',
        'couple',
        'package',
        'payment',
        'wedding',
        'rsvp',
        'gift',
        'auth',
        'template',
    ];

    /**
     * @var array<string, string>
     */
    public const ENTITY_LABELS = [
        'order'     => 'Pesanan',
        'couple'    => 'Pasangan',
        'package'   => 'Paket',
        'payment'   => 'Pembayaran',
        'wedding'   => 'Undangan',
        'rsvp'      => 'RSVP',
        'gift'      => 'Hadiah',
        'auth'      => 'Auth',
        'marketing' => 'Pemasaran',
        'template'  => 'Template',
    ];

    /**
     * @var array<string, string>
     */
    public const ACTION_LABELS = [
        'registered'        => 'Daftar',
        'selected'          => 'Pilih paket',
        'paid'              => 'Dibayar',
        'published'         => 'Diterbitkan',
        'unpublished'       => 'Dibatalkan terbit',
        'checkout_started'  => 'Mulai checkout',
        'checkout_failed'   => 'Checkout gagal',
        'fulfilled'         => 'Pesanan selesai',
        'created'           => 'Dibuat',
        'confirmed'         => 'Dikonfirmasi',
        'rejected'          => 'Ditolak',
        'login'             => 'Masuk',
        'logout'            => 'Keluar',
        'seed_catalog'      => 'Seed katalog',
        'deleted'           => 'Dihapus',
        'activated'         => 'Diaktifkan',
        'deactivated'       => 'Dinonaktifkan',
        'updated'           => 'Diperbarui',
    ];

    /**
     * Insert an audit log row for platform activity.
     *
     * @param int|null $weddingId Related wedding id, if any
     * @param string $entity Entity key (order, couple, auth, …)
     * @param string $action Action key (login, paid, created, …)
     * @param string|null $details Human-readable details
     * @param int|null $entityId Related entity row id
     * @return void
     */
    public function log(
        ?int $weddingId,
        string $entity,
        string $action,
        ?string $details = null,
        ?int $entityId = null,
    ): void {
        db_connect()->table('audit_logs')->insert([
            'wedding_id' => $weddingId,
            'entity'     => $entity,
            'entity_id'  => $entityId,
            'action'     => $action,
            'details'    => $details,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Translate an entity key into a display label.
     *
     * @param string $entity Entity key
     * @return string
     */
    public function entityLabel(string $entity): string
    {
        return self::ENTITY_LABELS[$entity] ?? ucfirst($entity);
    }

    /**
     * Translate an action key into a display label.
     *
     * @param string $action Action key
     * @return string
     */
    public function actionLabel(string $action): string
    {
        return self::ACTION_LABELS[$action] ?? ucfirst(str_replace('_', ' ', $action));
    }

    /**
     * Count tracked audit rows grouped by entity, in TRACKED_ENTITIES order.
     *
     * @return array{entity:string,total:int}[]
     */
    public function entityCounts(): array
    {
        $db   = db_connect();
        $rows = $db->table('audit_logs')
            ->select('entity, COUNT(*) AS total')
            ->whereIn('entity', self::TRACKED_ENTITIES)
            ->groupBy('entity')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['entity']] = (int) $row['total'];
        }

        $out = [];
        foreach (self::TRACKED_ENTITIES as $entity) {
            $out[] = [
                'entity' => $entity,
                'total'  => $map[$entity] ?? 0,
            ];
        }

        return $out;
    }

    /**
     * Total number of audit rows for tracked entities.
     *
     * @return int
     */
    public function trackedTotal(): int
    {
        return (int) db_connect()->table('audit_logs')
            ->whereIn('entity', self::TRACKED_ENTITIES)
            ->countAllResults();
    }

    /**
     * Recent platform events for the owner overview.
     *
     * @param int $limit Maximum rows to return
     * @return list<array<string, mixed>>
     */
    public function recent(int $limit = 12): array
    {
        return $this->decorateRows(
            db_connect()->table('audit_logs a')
                ->select('a.*, w.slug, w.groom_name, w.bride_name')
                ->join('weddings w', 'w.id = a.wedding_id', 'left')
                ->whereIn('a.entity', self::TRACKED_ENTITIES)
                ->orderBy('a.id', 'DESC')
                ->limit($limit)
                ->get()
                ->getResultArray()
        );
    }

    /**
     * Paginated activity directory for the owner dashboard.
     *
     * @param array{q?:string,entity?:string,page?:int} $filters
     * @return array{
     *   rows:list<array<string,mixed>>,
     *   q:string,
     *   entity:string,
     *   page:int,
     *   per_page:int,
     *   total:int,
     *   pager:Pager
     * }
     */
    public function activityDirectory(array $filters = []): array
    {
        $q      = trim((string) ($filters['q'] ?? ''));
        $entity = strtolower(trim((string) ($filters['entity'] ?? 'all')));
        if ($entity !== 'all' && ! in_array($entity, self::TRACKED_ENTITIES, true)) {
            $entity = 'all';
        }

        $page    = max(1, (int) ($filters['page'] ?? 1));
        $perPage = self::PER_PAGE;
        $db      = db_connect();

        $applyFilters = static function ($builder) use ($q, $entity) {
            if ($entity === 'all') {
                $builder->whereIn('a.entity', self::TRACKED_ENTITIES);
            } else {
                $builder->where('a.entity', $entity);
            }

            if ($q !== '') {
                $builder->groupStart()
                    ->like('a.details', $q)
                    ->orLike('a.action', $q)
                    ->orLike('a.entity', $q)
                    ->orLike('w.slug', $q)
                    ->orLike('w.groom_name', $q)
                    ->orLike('w.bride_name', $q)
                    ->groupEnd();
            }

            return $builder;
        };

        $total = (int) $applyFilters(
            $db->table('audit_logs a')
                ->join('weddings w', 'w.id = a.wedding_id', 'left')
        )->countAllResults();

        $offset = ($page - 1) * $perPage;
        $rows   = $this->decorateRows(
            $applyFilters(
                $db->table('audit_logs a')
                    ->select('a.*, w.slug, w.groom_name, w.bride_name')
                    ->join('weddings w', 'w.id = a.wedding_id', 'left')
                    ->orderBy('a.id', 'DESC')
                    ->limit($perPage, $offset)
            )->get()->getResultArray()
        );

        $pager = service('pager');
        $pager->store('activity', $page, $perPage, $total);
        $pager->only(['q', 'entity']);

        return [
            'rows'     => $rows,
            'q'        => $q,
            'entity'   => $entity,
            'page'     => $page,
            'per_page' => $perPage,
            'total'    => $total,
            'pager'    => $pager,
        ];
    }

    /**
     * Add human-readable labels to raw audit log rows.
     *
     * @param list<array<string, mixed>> $rows Raw join rows
     * @return list<array<string, mixed>>
     */
    protected function decorateRows(array $rows): array
    {
        foreach ($rows as &$row) {
            $pair = trim(($row['groom_name'] ?? '') . ' & ' . ($row['bride_name'] ?? ''), ' &');
            $row['entity_label']  = $this->entityLabel((string) ($row['entity'] ?? ''));
            $row['action_label']  = $this->actionLabel((string) ($row['action'] ?? ''));
            $row['couple_label']  = $pair !== '' ? $pair : null;
            $row['when_label']    = ! empty($row['created_at'])
                ? date('d M Y H:i', strtotime((string) $row['created_at']))
                : '—';
        }
        unset($row);

        return $rows;
    }
}
