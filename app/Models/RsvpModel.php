<?php

namespace App\Models;

use App\Entities\Rsvp;
use CodeIgniter\Model;

/**
 * Persists RSVP responses submitted for a wedding invitation.
 */
class RsvpModel extends Model
{
    protected $table         = 'rsvps';
    protected $primaryKey    = 'id';
    protected $returnType    = Rsvp::class;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'wedding_id', 'guest_id', 'name', 'attendance', 'guest_count', 'message',
    ];

    /**
     * List RSVPs for a wedding, newest first.
     *
     * @return list<Rsvp>
     */
    public function forWedding(int $weddingId): array
    {
        return $this->where('wedding_id', $weddingId)
            ->orderBy('id', 'DESC')
            ->findAll();
    }
}
