<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Persists aggregated RSVP / gift statistics keyed by wedding_id.
 */
class WeddingStatsModel extends Model
{
    protected $table         = 'wedding_stats';
    protected $primaryKey    = 'wedding_id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'wedding_id', 'rsvp_yes_count', 'rsvp_no_count', 'rsvp_maybe_count',
        'seats_reserved', 'gifts_confirmed_sum', 'updated_at',
    ];
}
