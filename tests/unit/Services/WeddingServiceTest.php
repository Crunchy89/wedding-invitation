<?php

namespace Tests\Unit\Services;

use App\Entities\Wedding;
use App\Models\BankAccountModel;
use App\Models\EventModel;
use App\Models\GalleryModel;
use App\Models\LoveStoryModel;
use App\Models\WeddingModel;
use App\Models\WeddingStatsModel;
use App\Models\WishModel;
use App\Services\AppCacheService;
use App\Services\WeddingService;
use CodeIgniter\Test\CIUnitTestCase;
use RuntimeException;
use Tests\Support\FakeCache;

/**
 * @internal
 */
final class WeddingServiceTest extends CIUnitTestCase
{
    /**
     * @return array{0:WeddingService,1:WeddingModel}
     */
    private function makeService(?Wedding $wedding = null): array
    {
        $weddings = $this->createMock(WeddingModel::class);
        $weddings->method('findBySlug')->willReturn($wedding);
        $weddings->method('findByUserId')->willReturn($wedding);
        $weddings->method('firstByIdAsc')->willReturn($wedding);
        $weddings->method('find')->willReturn($wedding);
        $weddings->method('update')->willReturn(true);

        $events = $this->createMock(EventModel::class);
        $events->method('forWedding')->willReturn([]);

        $galleries = $this->createMock(GalleryModel::class);
        $galleries->method('forWedding')->willReturn([]);

        $banks = $this->createMock(BankAccountModel::class);
        $banks->method('forWedding')->willReturn([]);

        $wishes = $this->createMock(WishModel::class);
        $wishes->method('recentForWedding')->willReturn([]);

        $stats = $this->createMock(WeddingStatsModel::class);
        $stats->method('find')->willReturn(null);

        $stories = $this->createMock(LoveStoryModel::class);
        $stories->method('forWedding')->willReturn([]);

        $cache = new AppCacheService(new FakeCache());

        $service = new WeddingService($weddings, $events, $galleries, $banks, $wishes, $stats, $stories, $cache);

        return [$service, $weddings];
    }

    private function sampleWedding(array $overrides = []): Wedding
    {
        return new Wedding(array_merge([
            'id'           => 7,
            'slug'         => 'andi-sari',
            'groom_name'   => 'Andi',
            'bride_name'   => 'Sari',
            'is_published' => 1,
            'wedding_date' => date('Y-m-d', strtotime('+30 days')),
        ], $overrides));
    }

    public function testGetBySlugThrowsWhenMissing(): void
    {
        [$service] = $this->makeService(null);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Pernikahan tidak ditemukan.');
        $service->getBySlug('missing');
    }

    public function testGetBySlugHydratesRelatedCollections(): void
    {
        [$service] = $this->makeService($this->sampleWedding());

        $data = $service->getBySlug('andi-sari');

        $this->assertSame(7, $data['wedding']->id);
        $this->assertSame([], $data['events']);
        $this->assertSame([], $data['galleries']);
        $this->assertSame([], $data['banks']);
        $this->assertSame([], $data['wishes']);
        $this->assertSame([], $data['stories']);
        $this->assertNull($data['stats']);
    }

    public function testGetBySlugPublishedOnlyRejectsDraft(): void
    {
        [$service] = $this->makeService($this->sampleWedding(['is_published' => 0]));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('belum dipublikasikan');
        $service->getBySlug('andi-sari', true);
    }

    public function testGetBySlugPublishedOnlyRejectsExpired(): void
    {
        [$service] = $this->makeService($this->sampleWedding([
            'wedding_date' => date('Y-m-d', strtotime('-2 days')),
        ]));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('kedaluwarsa');
        $service->getBySlug('andi-sari', true);
    }

    public function testGetForUserThrowsWhenNoWedding(): void
    {
        [$service] = $this->makeService(null);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Belum ada data pernikahan');
        $service->getForUser(99);
    }

    public function testGetBySlugPublishedOnlyUsesCacheOnSecondHit(): void
    {
        $store = new FakeCache();
        $cache = new AppCacheService($store);

        $wedding = $this->sampleWedding();
        $weddings = $this->createMock(WeddingModel::class);
        $weddings->expects($this->once())->method('findBySlug')->willReturn($wedding);

        $events = $this->createMock(EventModel::class);
        $events->expects($this->once())->method('forWedding')->willReturn([['title' => 'Akad']]);

        $galleries = $this->createMock(GalleryModel::class);
        $galleries->method('forWedding')->willReturn([]);

        $banks = $this->createMock(BankAccountModel::class);
        $banks->expects($this->exactly(2))->method('forWedding')->willReturn([]);

        $wishes = $this->createMock(WishModel::class);
        $wishes->expects($this->exactly(2))->method('recentForWedding')->willReturn([]);

        $stats = $this->createMock(WeddingStatsModel::class);
        $stats->expects($this->exactly(2))->method('find')->willReturn(null);

        $stories = $this->createMock(LoveStoryModel::class);
        $stories->method('forWedding')->willReturn([]);

        $service = new WeddingService($weddings, $events, $galleries, $banks, $wishes, $stats, $stories, $cache);

        $first  = $service->getBySlug('andi-sari', true);
        $second = $service->getBySlug('andi-sari', true);

        $this->assertSame('Akad', $first['events'][0]['title']);
        $this->assertSame($first['events'], $second['events']);
    }

    public function testUpdateWeddingDelegatesToModel(): void
    {
        [$service, $weddings] = $this->makeService($this->sampleWedding());
        $weddings->expects($this->once())
            ->method('update')
            ->with(7, ['hero_title' => 'Hello'])
            ->willReturn(true);

        $this->assertTrue($service->updateWedding(7, ['hero_title' => 'Hello']));
    }
}
