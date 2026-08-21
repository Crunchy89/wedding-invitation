<?php

namespace App\Services;

use App\Models\WeddingModel;

/**
 * Redis-backed cache for hot public reads only:
 * published invite shells + marketing catalogs.
 *
 * Banks, wishes, and stats stay live (sensitive / guest-written data).
 * Rate limits and login lockouts use the same cache() handler without
 * going through this service.
 */
class AppCacheService
{
    public const TTL_INVITE  = 300;  // 5 minutes
    public const TTL_CATALOG = 600;  // 10 minutes

    /**
     * Wire cache store and wedding lookups for invalidation by id.
     */
    public function __construct(
        protected $cache = null,
        protected WeddingModel $weddings = new WeddingModel(),
    ) {
        $this->cache ??= cache();
    }

    /**
     * Remember the static published-invite shell (wedding + related collections).
     * Caller should attach live banks/wishes/stats after this returns.
     *
     * @param string $slug Public invite slug
     * @param callable(): array{wedding: mixed, events: list, galleries: list, stories: list} $loader
     * @return array{wedding: mixed, events: list, galleries: list, stories: list}
     */
    public function rememberInviteShell(string $slug, callable $loader): array
    {
        $key = $this->inviteKey($slug);
        $cached = $this->cache->get($key);

        if (is_array($cached) && isset($cached['wedding'])) {
            return $cached;
        }

        $payload = $loader();
        $this->cache->save($key, $payload, self::TTL_INVITE);

        return $payload;
    }

    /**
     * Drop cached invite shell for a slug.
     */
    public function forgetInviteBySlug(?string $slug): void
    {
        if ($slug === null || $slug === '') {
            return;
        }

        $this->cache->delete($this->inviteKey($slug));
    }

    /**
     * Drop cached invite shell by wedding id (looks up slug).
     */
    public function forgetInviteByWeddingId(int $weddingId): void
    {
        if ($weddingId <= 0) {
            return;
        }

        $wedding = $this->weddings->find($weddingId);
        if ($wedding === null) {
            return;
        }

        $this->forgetInviteBySlug((string) ($wedding->slug ?? ''));
    }

    /**
     * Remember homepage marketing catalog.
     *
     * @param callable(): array $loader
     * @return array
     */
    public function rememberHomeCatalog(callable $loader): array
    {
        return $this->remember('catalog.home', self::TTL_CATALOG, $loader);
    }

    /**
     * Remember public order/templates catalog.
     *
     * @param callable(): array $loader
     * @return array
     */
    public function rememberOrderCatalog(callable $loader): array
    {
        return $this->remember('catalog.order', self::TTL_CATALOG, $loader);
    }

    /**
     * Drop marketing catalog caches (home + order).
     */
    public function forgetCatalogs(): void
    {
        $this->cache->delete($this->key('catalog.home'));
        $this->cache->delete($this->key('catalog.order'));
    }

    /**
     * @param callable(): array $loader
     * @return array
     */
    protected function remember(string $name, int $ttl, callable $loader): array
    {
        $key = $this->key($name);
        $cached = $this->cache->get($key);

        if (is_array($cached)) {
            return $cached;
        }

        $payload = $loader();
        $this->cache->save($key, $payload, $ttl);

        return $payload;
    }

    protected function inviteKey(string $slug): string
    {
        // CI4 forbids {}:()/\@: in keys — use dots, not colons.
        return $this->key('invite.' . strtolower(trim($slug)));
    }

    protected function key(string $name): string
    {
        return 'app.' . $name;
    }
}
