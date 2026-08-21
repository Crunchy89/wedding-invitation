<?php

namespace App\Database\Seeds;

use App\Services\OrderService;
use CodeIgniter\Database\Seeder;

class OrderCatalogSeeder extends Seeder
{
    public function run()
    {
        (new OrderService())->seedAddonsAndTemplatePrices();
    }
}
