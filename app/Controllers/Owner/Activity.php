<?php

namespace App\Controllers\Owner;

use App\Controllers\BaseController;
use App\Services\AuditService;

/**
 * Platform owner audit activity log browser.
 */
class Activity extends BaseController
{
    /**
     * List tracked activity with search and entity filters.
     *
     * @return string
     */
    public function index()
    {
        $audit   = new AuditService();
        $filters = [
            'q'      => (string) $this->request->getGet('q'),
            'entity' => (string) ($this->request->getGet('entity') ?? 'all'),
            'page'   => (int) ($this->request->getGet('page') ?? 1),
        ];

        return view('owner/activity', [
            'title'        => 'Aktivitas',
            'ownerNav'     => 'activity',
            'activity'     => $audit->activityDirectory($filters),
            'entityCounts' => $audit->entityCounts(),
            'trackedTotal' => $audit->trackedTotal(),
            'entityLabels' => AuditService::ENTITY_LABELS,
        ]);
    }
}
