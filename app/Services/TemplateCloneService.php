<?php

namespace App\Services;

use App\Entities\Wedding;
use App\Models\BankAccountModel;
use App\Models\EventModel;
use App\Models\GalleryModel;
use App\Models\InviteTemplateModel;
use App\Models\LoveStoryModel;
use App\Models\WeddingModel;
use RuntimeException;

/**
 * Copies invitation content from an immutable template wedding into a couple wedding.
 * Never writes back to the template original.
 */
class TemplateCloneService
{
    /** @var list<string> */
    protected array $copyFields = [
        'theme_key',
        'hero_title', 'hero_subtitle', 'story', 'cover_image',
        'groom_photo', 'bride_photo', 'couple_photo',
        'groom_bio', 'bride_bio', 'invite_sections', 'music_url', 'guest_capacity',
    ];

    /**
     * Wire wedding/template models used for content cloning.
     */
    public function __construct(
        protected WeddingModel $weddings = new WeddingModel(),
        protected InviteTemplateModel $templates = new InviteTemplateModel(),
        protected EventModel $events = new EventModel(),
        protected GalleryModel $galleries = new GalleryModel(),
        protected BankAccountModel $banks = new BankAccountModel(),
        protected LoveStoryModel $stories = new LoveStoryModel(),
    ) {
    }

    /**
     * Resolve the source template wedding id for a catalog invite template.
     *
     * @param int|null $inviteTemplateId Catalog invite_templates.id
     * @return int|null Template wedding id, or null when unresolved
     */
    public function resolveTemplateWeddingId(?int $inviteTemplateId): ?int
    {
        if ($inviteTemplateId === null || $inviteTemplateId <= 0) {
            return null;
        }

        $template = $this->templates->find($inviteTemplateId);
        if ($template === null) {
            return null;
        }

        $linked = (int) ($template['template_wedding_id'] ?? 0);
        if ($linked > 0) {
            return $linked;
        }

        // Fallback: first published template master.
        /** @var Wedding|null $master */
        $master = $this->weddings->where('is_template', 1)->orderBy('id', 'ASC')->first();

        return $master ? (int) $master->id : null;
    }

    /**
     * Overlay template content + child rows onto an existing couple wedding.
     * Couple identity fields (names, date, slug, user) are preserved unless overridden.
     *
     * @param int $sourceWeddingId Immutable template wedding id
     * @param int $targetWeddingId Couple wedding id to update
     * @param array<string,mixed> $overrides Field overrides applied after the copy
     * @throws RuntimeException When source/target is missing, target is a template, or update fails
     * @return void
     */
    public function applyTemplateToWedding(int $sourceWeddingId, int $targetWeddingId, array $overrides = []): void
    {
        /** @var Wedding|null $source */
        $source = $this->weddings->find($sourceWeddingId);
        /** @var Wedding|null $target */
        $target = $this->weddings->find($targetWeddingId);

        if ($source === null || $target === null) {
            throw new RuntimeException('Template atau undangan pasangan tidak ditemukan.');
        }

        if ((int) ($target->is_template ?? 0) === 1) {
            throw new RuntimeException('Tidak dapat menimpa undangan template asli.');
        }

        $payload = ['cloned_from_wedding_id' => $sourceWeddingId];
        foreach ($this->copyFields as $field) {
            $payload[$field] = $source->{$field} ?? null;
        }

        foreach ($overrides as $key => $value) {
            $payload[$key] = $value;
        }

        if (! $this->weddings->update($targetWeddingId, $payload)) {
            throw new RuntimeException('Tidak dapat menyalin konten template.');
        }

        $this->replaceChildren($sourceWeddingId, $targetWeddingId);
    }

    /**
     * Replace target child rows (events, galleries, banks, stories) with source copies.
     *
     * @param int $fromId Source wedding id
     * @param int $toId Target wedding id
     * @return void
     */
    protected function replaceChildren(int $fromId, int $toId): void
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        foreach (['events', 'galleries', 'bank_accounts', 'love_stories'] as $table) {
            if (! $db->tableExists($table)) {
                continue;
            }
            $db->table($table)->where('wedding_id', $toId)->delete();
            $rows = $db->table($table)->where('wedding_id', $fromId)->get()->getResultArray();
            foreach ($rows as $row) {
                unset($row['id']);
                $row['wedding_id'] = $toId;
                if (array_key_exists('created_at', $row)) {
                    $row['created_at'] = $now;
                }
                if (array_key_exists('updated_at', $row)) {
                    $row['updated_at'] = $now;
                }
                $db->table($table)->insert($row);
            }
        }
    }
}
