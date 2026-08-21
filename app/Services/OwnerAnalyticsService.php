<?php

namespace App\Services;

use App\Models\PackagePaymentModel;
use App\Models\UserModel;
use App\Models\WeddingModel;
use CodeIgniter\Pager\Pager;

/**
 * Owner HQ analytics: KPIs, couple/order directories, and revenue helpers.
 */
class OwnerAnalyticsService
{
    public const COUPLES_PER_PAGE = 10;
    public const ORDERS_PER_PAGE  = 10;

    /**
     * Wire user, wedding, and payment models for analytics.
     */
    public function __construct(
        protected UserModel $users = new UserModel(),
        protected WeddingModel $weddings = new WeddingModel(),
        protected PackagePaymentModel $payments = new PackagePaymentModel(),
    ) {
    }

    /**
     * Overview KPIs + charts (no directory tables).
     *
     * @return array<string, mixed>
     */
    public function dashboard(): array
    {
        $monthStart = date('Y-m-01 00:00:00');
        $monthEnd   = date('Y-m-t 23:59:59');
        $monthLabel = date('F Y');

        $paidThisMonth = $this->paidPaymentsBetween($monthStart, $monthEnd);
        $coupleStats   = $this->coupleStatusCounts();
        $orderStats    = $this->orderStatusCounts();

        return [
            'month_label'          => $monthLabel,
            'profit_this_month'    => $this->sumAmounts($paidThisMonth),
            'couples_this_month'   => $this->countCouplesBetween($monthStart, $monthEnd),
            'paying_this_month'    => count($paidThisMonth),
            'published_this_month' => $this->countPublishedBetween($monthStart, $monthEnd),
            'totals'               => [
                'couples'   => $coupleStats['total'],
                'active'    => $coupleStats['active'],
                'inactive'  => $coupleStats['inactive'],
                'orders'    => $orderStats['total'],
                'paid'      => $this->weddings->where('payment_status', 'paid')->where('is_template', 0)->countAllResults(),
                'published' => $this->weddings->where('is_published', 1)->where('is_template', 0)->countAllResults(),
                'revenue'   => $this->sumAmounts($this->paidPaymentsBetween(null, null)),
            ],
            'order_counts' => $orderStats,
            'chart'        => $this->monthlySeries(6),
        ];
    }

    /**
     * Count couple accounts by active/inactive status.
     *
     * @return array{total:int,active:int,inactive:int}
     */
    public function coupleStatusCounts(): array
    {
        $db    = db_connect();
        $rows  = $db->table('users')
            ->select('is_active, COUNT(*) AS total')
            ->where('role', 'couple')
            ->groupBy('is_active')
            ->get()
            ->getResultArray();

        $active   = 0;
        $inactive = 0;
        foreach ($rows as $row) {
            if ((int) $row['is_active'] === 1) {
                $active = (int) $row['total'];
            } else {
                $inactive = (int) $row['total'];
            }
        }

        return [
            'total'    => $active + $inactive,
            'active'   => $active,
            'inactive' => $inactive,
        ];
    }

    /**
     * Paginated couple accounts with optional search + active filter.
     *
     * @param array{q?:string,status?:string,page?:int} $filters Directory filters
     * @return array{
     *   rows:list<array<string,mixed>>,
     *   q:string,
     *   status:string,
     *   page:int,
     *   per_page:int,
     *   total:int,
     *   pager:Pager
     * }
     */
    public function couplesDirectory(array $filters = []): array
    {
        $q      = trim((string) ($filters['q'] ?? ''));
        $status = strtolower(trim((string) ($filters['status'] ?? 'all')));
        if (! in_array($status, ['all', 'active', 'inactive'], true)) {
            $status = 'all';
        }

        $page    = max(1, (int) ($filters['page'] ?? 1));
        $perPage = self::COUPLES_PER_PAGE;
        $db      = db_connect();

        $applyFilters = static function ($builder) use ($q, $status) {
            $builder->where('u.role', 'couple');

            if ($status === 'active') {
                $builder->where('u.is_active', 1);
            } elseif ($status === 'inactive') {
                $builder->where('u.is_active', 0);
            }

            if ($q !== '') {
                $builder->groupStart()
                    ->like('u.name', $q)
                    ->orLike('u.email', $q)
                    ->orLike('w.groom_name', $q)
                    ->orLike('w.bride_name', $q)
                    ->orLike('w.slug', $q)
                    ->groupEnd();
            }

            return $builder;
        };

        $countBuilder = $applyFilters(
            $db->table('users u')
                ->select('u.id')
                ->join('weddings w', 'w.user_id = u.id AND COALESCE(w.is_template, 0) = 0', 'left')
                ->groupBy('u.id')
        );
        $total = count($countBuilder->get()->getResultArray());

        $offset = ($page - 1) * $perPage;
        $rows   = $applyFilters(
            $db->table('users u')
                ->select('u.id, u.name, u.email, u.is_active, u.created_at,
                    MAX(w.slug) AS slug,
                    MAX(w.groom_name) AS groom_name,
                    MAX(w.bride_name) AS bride_name,
                    MAX(w.is_published) AS is_published,
                    MAX(w.payment_status) AS payment_status,
                    MAX(pl.name) AS plan_name')
                ->join('weddings w', 'w.user_id = u.id AND COALESCE(w.is_template, 0) = 0', 'left')
                ->join('pricing_plans pl', 'pl.id = w.pricing_plan_id', 'left')
                ->groupBy('u.id')
                ->orderBy('u.created_at', 'DESC')
                ->limit($perPage, $offset)
        )->get()->getResultArray();

        $pager = service('pager');
        $pager->store('couples', $page, $perPage, $total);
        $pager->only(['q', 'status']);

        return [
            'rows'     => $rows,
            'q'        => $q,
            'status'   => $status,
            'page'     => $page,
            'per_page' => $perPage,
            'total'    => $total,
            'pager'    => $pager,
        ];
    }

    /**
     * Count orders grouped by status.
     *
     * @return array{total:int,pending:int,paid:int,failed:int,fulfilled:int}
     */
    public function orderStatusCounts(): array
    {
        $db   = db_connect();
        $rows = $db->table('orders')
            ->select('status, COUNT(*) AS total')
            ->groupBy('status')
            ->get()
            ->getResultArray();

        $counts = [
            'pending'   => 0,
            'paid'      => 0,
            'failed'    => 0,
            'fulfilled' => 0,
        ];
        foreach ($rows as $row) {
            $key = (string) ($row['status'] ?? '');
            if (isset($counts[$key])) {
                $counts[$key] = (int) $row['total'];
            }
        }

        return [
            'total'     => array_sum($counts),
            'pending'   => $counts['pending'],
            'paid'      => $counts['paid'],
            'failed'    => $counts['failed'],
            'fulfilled' => $counts['fulfilled'],
        ];
    }

    /**
     * Paginated orders with search + status filter.
     *
     * @param array{q?:string,status?:string,page?:int} $filters Directory filters
     * @return array{
     *   rows:list<array<string,mixed>>,
     *   q:string,
     *   status:string,
     *   page:int,
     *   per_page:int,
     *   total:int,
     *   pager:Pager
     * }
     */
    public function ordersDirectory(array $filters = []): array
    {
        $q      = trim((string) ($filters['q'] ?? ''));
        $status = strtolower(trim((string) ($filters['status'] ?? 'all')));
        $allowed = ['all', 'pending', 'paid', 'failed', 'fulfilled'];
        if (! in_array($status, $allowed, true)) {
            $status = 'all';
        }

        $page    = max(1, (int) ($filters['page'] ?? 1));
        $perPage = self::ORDERS_PER_PAGE;
        $db      = db_connect();

        $applyFilters = static function ($builder) use ($q, $status) {
            if ($status !== 'all') {
                $builder->where('o.status', $status);
            }

            if ($q !== '') {
                $builder->groupStart()
                    ->like('o.order_code', $q)
                    ->orLike('o.email', $q)
                    ->orLike('o.name', $q)
                    ->orLike('o.groom_name', $q)
                    ->orLike('o.bride_name', $q)
                    ->groupEnd();
            }

            return $builder;
        };

        $countBuilder = $applyFilters($db->table('orders o'));
        $total        = $countBuilder->countAllResults();

        $offset = ($page - 1) * $perPage;
        $rows   = $applyFilters(
            $db->table('orders o')
                ->select('o.*, t.name AS template_name')
                ->join('invite_templates t', 't.id = o.invite_template_id', 'left')
                ->orderBy('o.created_at', 'DESC')
                ->limit($perPage, $offset)
        )->get()->getResultArray();

        $pager = service('pager');
        $pager->store('orders', $page, $perPage, $total);
        $pager->only(['q', 'status']);

        return [
            'rows'     => $rows,
            'q'        => $q,
            'status'   => $status,
            'page'     => $page,
            'per_page' => $perPage,
            'total'    => $total,
            'pager'    => $pager,
        ];
    }

    /**
     * Paid package_payments rows optionally bounded by paid_at range.
     *
     * @param string|null $from Inclusive start datetime, or null for open start
     * @param string|null $to Inclusive end datetime, or null for open end
     * @return list<array<string, mixed>>
     */
    protected function paidPaymentsBetween(?string $from, ?string $to): array
    {
        $builder = $this->payments->where('status', 'paid');
        if ($from !== null) {
            $builder->where('paid_at >=', $from);
        }
        if ($to !== null) {
            $builder->where('paid_at <=', $to);
        }

        return $builder->orderBy('paid_at', 'DESC')->findAll();
    }

    /**
     * Count couple users created within a datetime range.
     *
     * @param string $from Inclusive start datetime
     * @param string $to Inclusive end datetime
     * @return int
     */
    protected function countCouplesBetween(string $from, string $to): int
    {
        return $this->users
            ->where('role', 'couple')
            ->where('created_at >=', $from)
            ->where('created_at <=', $to)
            ->countAllResults();
    }

    /**
     * Count non-template weddings published within a datetime range.
     *
     * @param string $from Inclusive start datetime
     * @param string $to Inclusive end datetime
     * @return int
     */
    protected function countPublishedBetween(string $from, string $to): int
    {
        return $this->weddings
            ->where('is_published', 1)
            ->where('is_template', 0)
            ->where('published_at >=', $from)
            ->where('published_at <=', $to)
            ->countAllResults();
    }

    /**
     * Sum parsed amount_label values from payment rows.
     *
     * @param list<array<string, mixed>> $rows Payment rows
     * @return int Total in rupiah major units
     */
    protected function sumAmounts(array $rows): int
    {
        $total = 0;
        foreach ($rows as $row) {
            $total += $this->parseAmount((string) ($row['amount_label'] ?? '0'));
        }

        return $total;
    }

    /**
     * Indonesian-style labels like "149.000" → 149000.
     *
     * @param string $label Amount label
     * @return int Parsed integer amount
     */
    public function parseAmount(string $label): int
    {
        return (int) preg_replace('/\D+/', '', $label);
    }

    /**
     * Build monthly chart series for revenue, signups, and paid counts.
     *
     * @param int $months Number of months ending at the current month
     * @return array{labels:list<string>,revenue:list<int>,signups:list<int>,paid:list<int>}
     */
    protected function monthlySeries(int $months): array
    {
        $labels  = [];
        $revenue = [];
        $signups = [];
        $paid    = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $start = date('Y-m-01 00:00:00', strtotime("-{$i} months"));
            $end   = date('Y-m-t 23:59:59', strtotime("-{$i} months"));

            $labels[]  = date('M Y', strtotime($start));
            $monthPaid = $this->paidPaymentsBetween($start, $end);
            $revenue[] = $this->sumAmounts($monthPaid);
            $paid[]    = count($monthPaid);
            $signups[] = $this->countCouplesBetween($start, $end);
        }

        return compact('labels', 'revenue', 'signups', 'paid');
    }

    /**
     * Format an integer amount as an Indonesian rupiah label.
     *
     * @param int $amount Amount in rupiah major units
     * @return string
     */
    public function formatIdr(int $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
}
