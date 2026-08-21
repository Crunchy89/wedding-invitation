<?php

namespace Tests\Unit\Services;

use App\Services\AppCacheService;
use CodeIgniter\Test\CIUnitTestCase;
use Tests\Support\FakeCache;

/**
 * @internal
 */
final class AppCacheServiceTest extends CIUnitTestCase
{
    private FakeCache $store;
    private AppCacheService $cache;

    protected function setUp(): void
    {
        parent::setUp();
        $this->store = new FakeCache();
        $this->cache = new AppCacheService($this->store);
    }

    public function testRememberInviteShellCachesPayload(): void
    {
        $calls = 0;
        $loader = function () use (&$calls): array {
            $calls++;

            return [
                'wedding'   => (object) ['id' => 1, 'slug' => 'andi-sari'],
                'events'    => [['title' => 'Reception']],
                'galleries' => [],
                'stories'   => [],
            ];
        };

        $first  = $this->cache->rememberInviteShell('andi-sari', $loader);
        $second = $this->cache->rememberInviteShell('andi-sari', $loader);

        $this->assertSame(1, $calls);
        $this->assertSame($first, $second);
        $this->assertSame('Reception', $second['events'][0]['title']);
    }

    public function testForgetInviteBySlugForcesReload(): void
    {
        $calls = 0;
        $loader = static function () use (&$calls): array {
            $calls++;

            return [
                'wedding'   => (object) ['id' => 1],
                'events'    => [],
                'galleries' => [],
                'stories'   => [],
            ];
        };

        $this->cache->rememberInviteShell('demo', $loader);
        $this->cache->forgetInviteBySlug('demo');
        $this->cache->rememberInviteShell('demo', $loader);

        $this->assertSame(2, $calls);
    }

    public function testRememberHomeCatalogAndForget(): void
    {
        $calls = 0;
        $loader = static function () use (&$calls): array {
            $calls++;

            return ['templates' => [], 'plans' => []];
        };

        $this->cache->rememberHomeCatalog($loader);
        $this->cache->rememberHomeCatalog($loader);
        $this->assertSame(1, $calls);

        $this->cache->forgetCatalogs();
        $this->cache->rememberHomeCatalog($loader);
        $this->assertSame(2, $calls);
    }
}
