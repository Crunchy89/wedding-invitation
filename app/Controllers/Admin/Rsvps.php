<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\RsvpModel;
use App\Services\WeddingService;

/**
 * Couple admin RSVP listing.
 */
class Rsvps extends BaseController
{
    /**
     * List RSVP responses for the wedding.
     *
     * @return string
     */
    public function index()
    {
        $data = (new WeddingService())->getPrimary();

        return view('admin/rsvps/index', [
            'title'   => 'RSVP',
            'wedding' => $data['wedding'],
            'rsvps'   => model(RsvpModel::class)->forWedding((int) $data['wedding']->id),
        ]);
    }
}
