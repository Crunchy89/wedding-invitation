<?php

namespace App\Database\Seeds;

use App\Services\MarketingService;
use CodeIgniter\Database\Seeder;

class MarketingSeeder extends Seeder
{
    public function run()
    {
        (new MarketingService())->seedDummyCatalog(true);
    }
}
