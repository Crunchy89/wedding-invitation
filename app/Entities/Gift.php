<?php

namespace App\Entities;

use CodeIgniter\Entity\Entity;

class Gift extends Entity
{
    protected $dates = ['created_at', 'updated_at'];
    protected $casts = [
        'id'              => 'integer',
        'wedding_id'      => 'integer',
        'bank_account_id' => 'integer',
        'amount'          => 'float',
    ];
}
