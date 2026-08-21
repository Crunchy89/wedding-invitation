<?php

namespace App\Controllers\Owner;

use App\Controllers\BaseController;
use App\Services\OwnerAnalyticsService;

/**
 * Platform owner couple/user directory.
 */
class Users extends BaseController
{
    /**
     * List couple accounts with search and status filters.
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

        return view('owner/users', [
            'title'     => 'Pengguna',
            'ownerNav'  => 'users',
            'counts'    => $analytics->coupleStatusCounts(),
            'couples'   => $analytics->couplesDirectory($filters),
        ]);
    }
}
