<?php

namespace App\Controllers\Owner;

use App\Controllers\BaseController;
use App\Services\AuditService;
use App\Services\OwnerAnalyticsService;

/**
 * Platform owner overview dashboard with analytics and recent audit logs.
 */
class Dashboard extends BaseController
{
    /**
     * Show the owner dashboard overview.
     *
     * @return string
     */
    public function index()
    {
        $analytics = new OwnerAnalyticsService();
        $data      = $analytics->dashboard();

        return view('owner/dashboard', [
            'title'       => 'Ringkasan',
            'ownerNav'    => 'overview',
            'stats'       => $data,
            'recentLogs'  => (new AuditService())->recent(10),
            'formatIdr'   => [$analytics, 'formatIdr'],
        ]);
    }
}
