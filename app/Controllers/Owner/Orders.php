<?php

namespace App\Controllers\Owner;

use App\Controllers\BaseController;
use App\Services\OwnerAnalyticsService;

/**
 * Platform owner order directory and status filtering.
 */
class Orders extends BaseController
{
    /**
     * List orders with search and status filters.
     *
     * @return string
     */
    public function index()
    {
        $analytics = new OwnerAnalyticsService();
        $filters   = [
            'q'      => (string) $this->request->getGet('q'),
            'status' => (string) ($this->request->getGet('status') ?? 'all'),
            'page'   => (int) ($this->request->getGet('page') ?? 1),
        ];

        return view('owner/orders', [
            'title'     => 'Pesanan',
            'ownerNav'  => 'orders',
            'counts'    => $analytics->orderStatusCounts(),
            'orders'    => $analytics->ordersDirectory($filters),
            'formatIdr' => [$analytics, 'formatIdr'],
        ]);
    }
}
