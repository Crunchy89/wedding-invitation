<?php

namespace App\Services;

use App\Models\EventModel;
use App\Models\GalleryModel;
use App\Models\BankAccountModel;
use App\Models\LoveStoryModel;
use App\Models\WishModel;
use App\Models\WeddingModel;
use App\Models\WeddingStatsModel;
use RuntimeException;

/**
 * Aggregates wedding invite data (events, gallery, banks, wishes, stats).
 */
class WeddingService
{
    /**
     * Wire wedding and related models used for invite hydration.
     */
    public function __construct(
        protected WeddingModel $weddings = new WeddingModel(),
        protected EventModel $events = new EventModel(),
        protected GalleryModel $galleries = new GalleryModel(),
        protected BankAccountModel $banks = new BankAccountModel(),
        protected WishModel $wishes = new WishModel(),
        protected WeddingStatsModel $stats = new WeddingStatsModel(),
        protected LoveStoryModel $loveStories = new LoveStoryModel(),
        protected AppCacheService $cache = new AppCacheService(),
    ) {
    }

    /**
     * Load a wedding by slug, optionally requiring published + not expired.
     *
     * Published public invites cache the static shell (wedding, events, gallery,
     * banks, stories). Wishes and stats stay live so guest RSVPs show immediately.
     *
     * @param string $slug Public invite slug
     * @param bool $publishedOnly When true, reject unpublished or expired weddings
     * @throws RuntimeException When missing, unpublished, or expired
     * @return array{wedding: object, events: list, galleries: list, banks: list, wishes: list, stories: list, stats: mixed}
     */
    public function getBySlug(string $slug, bool $publishedOnly = false): array
    {
        if (! $publishedOnly) {
            $wedding = $this->weddings->findBySlug($slug);

            if ($wedding === null) {
                throw new RuntimeException('Pernikahan tidak ditemukan.');
            }

            return $this->hydrate((int) $wedding->id, $wedding);
        }

        $shell = $this->cache->rememberInviteShell($slug, function () use ($slug) {
            $wedding = $this->weddings->findBySlug($slug);

            if ($wedding === null) {
                throw new RuntimeException('Pernikahan tidak ditemukan.');
            }

            if ((int) $wedding->is_published !== 1) {
                throw new RuntimeException('Undangan ini belum dipublikasikan.');
            }

            if ($wedding->isExpired()) {
                throw new RuntimeException('Undangan ini sudah kedaluwarsa — tanggal pernikahan telah lewat.');
            }

            return $this->hydrateShell((int) $wedding->id, $wedding);
        });

        $weddingId = (int) $shell['wedding']->id;

        return $shell + [
            'banks'  => $this->banks->forWedding($weddingId),
            'wishes' => $this->wishes->recentForWedding($weddingId),
            'stats'  => $this->stats->find($weddingId),
        ];
    }

    /**
     * Load the wedding owned by a couple user (legacy fallback to first wedding).
     *
     * @param int $userId Couple user id
     * @throws RuntimeException When no wedding exists for the account
     * @return array{wedding: object, events: list, galleries: list, banks: list, wishes: list, stories: list, stats: mixed}
     */
    public function getForUser(int $userId): array
    {
        $wedding = $this->weddings->findByUserId($userId);

        if ($wedding === null) {
            // Fallback for legacy seed without user_id
            $wedding = $this->weddings->firstByIdAsc();
        }

        if ($wedding === null) {
            throw new RuntimeException('Belum ada data pernikahan untuk akun ini.');
        }

        return $this->hydrate((int) $wedding->id, $wedding);
    }

    /**
     * Load the session couple's wedding, or the first wedding when not logged in.
     *
     * @throws RuntimeException When no wedding data exists
     * @return array{wedding: object, events: list, galleries: list, banks: list, wishes: list, stories: list, stats: mixed}
     */
    public function getPrimary(): array
    {
        $userId = (int) (session('admin_id') ?? 0);
        if ($userId > 0) {
            return $this->getForUser($userId);
        }

        $wedding = $this->weddings->firstByIdAsc();

        if ($wedding === null) {
            throw new RuntimeException('Belum ada data pernikahan.');
        }

        return $this->hydrate((int) $wedding->id, $wedding);
    }

    /**
     * Update wedding row fields by id.
     *
     * @param int $id Wedding id
     * @param array<string, mixed> $data Column values to persist
     * @return bool Whether the update succeeded
     */
    public function updateWedding(int $id, array $data): bool
    {
        $existing = $this->weddings->find($id);
        $ok       = $this->weddings->update($id, $data);

        if ($ok) {
            $oldSlug = is_object($existing) ? (string) ($existing->slug ?? '') : (string) ($existing['slug'] ?? '');
            $newSlug = isset($data['slug']) ? (string) $data['slug'] : $oldSlug;
            $this->cache->forgetInviteBySlug($oldSlug);
            if ($newSlug !== '' && $newSlug !== $oldSlug) {
                $this->cache->forgetInviteBySlug($newSlug);
            }
        }

        return $ok;
    }

    /**
     * Fetch RSVP summary via the `sp_rsvp_summary` stored procedure.
     *
     * @param int $weddingId Wedding id
     * @return array<string, mixed>|null First result row, or null when empty
     */
    public function summaryViaProcedure(int $weddingId): ?array
    {
        $db = db_connect();
        $result = $db->query('CALL sp_rsvp_summary(?)', [$weddingId]);
        $row = $result->getRowArray();
        $result->freeResult();

        // Clear remaining result sets from CALL
        while ($db->connID->more_results() && $db->connID->next_result()) {
            $extra = $db->connID->store_result();
            if ($extra instanceof \mysqli_result) {
                $extra->free();
            }
        }

        return $row ?: null;
    }

    /**
     * Attach related invite collections to a wedding entity.
     *
     * @param int $weddingId Wedding id
     * @param mixed $wedding Wedding entity or row
     * @return array{wedding: mixed, events: list, galleries: list, banks: list, wishes: list, stories: list, stats: mixed}
     */
    protected function hydrate(int $weddingId, $wedding): array
    {
        return $this->hydrateShell($weddingId, $wedding) + [
            'banks'  => $this->banks->forWedding($weddingId),
            'wishes' => $this->wishes->recentForWedding($weddingId),
            'stats'  => $this->stats->find($weddingId),
        ];
    }

    /**
     * Static invite shell used for Redis caching (no banks/wishes/stats).
     * Banks stay live so account numbers are not stored in Redis.
     *
     * @param int $weddingId Wedding id
     * @param mixed $wedding Wedding entity or row
     * @return array{wedding: mixed, events: list, galleries: list, stories: list}
     */
    protected function hydrateShell(int $weddingId, $wedding): array
    {
        return [
            'wedding'   => $wedding,
            'events'    => $this->events->forWedding($weddingId),
            'galleries' => $this->galleries->forWedding($weddingId),
            'stories'   => $this->loveStories->forWedding($weddingId),
        ];
    }
}
