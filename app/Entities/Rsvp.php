<?php

namespace App\Entities;

use CodeIgniter\Entity\Entity;

class Rsvp extends Entity
{
    protected $dates = ['created_at', 'updated_at'];
    protected $casts = [
        'id'          => 'integer',
        'wedding_id'  => 'integer',
        'guest_id'    => 'integer',
        'guest_count' => 'integer',
    ];
}
