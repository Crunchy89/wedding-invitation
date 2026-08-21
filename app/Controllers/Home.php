<?php

namespace App\Controllers;

use App\Services\MarketingService;

/**
 * Serves the public marketing home page.
 */
class Home extends BaseController
{
    /**
     * Show the marketing landing page with template catalog.
     *
     * @return string
     */
    public function index()
    {
        $catalog = (new MarketingService())->getHomeCatalog();

        return view('marketing/home', array_merge($catalog, [
            'title' => 'Vows — Online Wedding Invitations',
        ]));
    }
}
