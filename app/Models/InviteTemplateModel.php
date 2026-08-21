<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Persists invite design templates available for wedding invitations.
 */
class InviteTemplateModel extends Model
{
    protected $table         = 'invite_templates';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'slug', 'name', 'style', 'theme_key', 'image_url', 'preview_path', 'template_wedding_id',
        'price_amount', 'description', 'css_path', 'js_path',
        'is_active', 'sort_order',
    ];

    /**
     * Return active templates ordered by sort_order.
     *
     * @return list<array<string, mixed>>
     */
    public function activeOrdered(): array
    {
        return $this->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->findAll();
    }
}
