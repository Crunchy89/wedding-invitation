<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Persists audit-log entries for wedding-scoped admin actions.
 */
class AuditLogModel extends Model
{
    protected $table         = 'audit_logs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['wedding_id', 'entity', 'entity_id', 'action', 'details', 'created_at'];

    /**
     * Recent audit log rows for a wedding, newest first.
     *
     * @return list<array<string, mixed>>
     */
    public function recentForWedding(int $weddingId, int $limit = 15): array
    {
        return $this->where('wedding_id', $weddingId)
            ->orderBy('id', 'DESC')
            ->findAll($limit);
    }
}
