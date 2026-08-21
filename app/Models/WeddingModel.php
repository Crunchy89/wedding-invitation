<?php

namespace App\Models;

use App\Entities\Wedding;
use CodeIgniter\Model;

/**
 * Persists wedding invitation records and lookup helpers by slug / user.
 */
class WeddingModel extends Model
{
    protected $table         = 'weddings';
    protected $primaryKey    = 'id';
    protected $returnType    = Wedding::class;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'user_id', 'pricing_plan_id', 'invite_template_id', 'theme_key', 'is_template', 'cloned_from_wedding_id',
        'payment_status', 'is_published', 'published_at',
        'slug', 'groom_name', 'bride_name', 'wedding_date', 'hero_title',
        'hero_subtitle', 'story', 'cover_image', 'groom_photo', 'bride_photo', 'couple_photo',
        'groom_bio', 'bride_bio', 'invite_sections', 'guest_capacity', 'music_url',
    ];

    /**
     * Find a wedding by its public URL slug.
     *
     * @return Wedding|null
     */
    public function findBySlug(string $slug): ?Wedding
    {
        return $this->where('slug', $slug)->first();
    }

    /**
     * Find the non-template wedding owned by a user.
     *
     * @return Wedding|null
     */
    public function findByUserId(int $userId): ?Wedding
    {
        return $this->where('user_id', $userId)
            ->where('is_template', 0)
            ->first();
    }

    /**
     * Find a published wedding by slug whose date is still upcoming or today.
     *
     * @return Wedding|null
     */
    public function findPublishedBySlug(string $slug): ?Wedding
    {
        return $this->where('slug', $slug)
            ->where('is_published', 1)
            ->where('wedding_date >=', date('Y-m-d'))
            ->first();
    }

    /**
     * First published live wedding (upcoming or today), for demos.
     *
     * @return Wedding|null
     */
    public function firstDemoLive(): ?Wedding
    {
        return $this->where('is_published', 1)
            ->where('wedding_date >=', date('Y-m-d'))
            ->orderBy('id', 'ASC')
            ->first();
    }

    /**
     * First non-template wedding by ascending id.
     *
     * @return Wedding|null
     */
    public function firstByIdAsc(): ?Wedding
    {
        return $this->where('is_template', 0)
            ->orderBy('id', 'ASC')
            ->first();
    }

    /**
     * First template wedding by ascending id.
     *
     * @return Wedding|null
     */
    public function firstTemplate(): ?Wedding
    {
        return $this->where('is_template', 1)
            ->orderBy('id', 'ASC')
            ->first();
    }

    /**
     * Whether any wedding already uses the given slug.
     */
    public function slugExists(string $slug): bool
    {
        return $this->where('slug', $slug)->first() !== null;
    }

    /**
     * Count weddings with payment_status paid.
     */
    public function countPaid(): int
    {
        return $this->where('payment_status', 'paid')->countAllResults();
    }

    /**
     * Count published weddings.
     */
    public function countPublished(): int
    {
        return $this->where('is_published', 1)->countAllResults();
    }

    /**
     * Count weddings published within an inclusive datetime range.
     */
    public function countPublishedBetween(string $from, string $to): int
    {
        return $this->where('is_published', 1)
            ->where('published_at >=', $from)
            ->where('published_at <=', $to)
            ->countAllResults();
    }
}
