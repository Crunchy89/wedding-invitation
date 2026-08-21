<?php

namespace Tests\Unit\Services;

use App\Models\GiftLedgerModel;
use App\Models\GiftModel;
use App\Models\WeddingStatsModel;
use App\Services\GiftService;
use CodeIgniter\Test\CIUnitTestCase;
use RuntimeException;

/**
 * @internal
 */
final class GiftServiceTest extends CIUnitTestCase
{
    public function testSubmitInsertsPendingGiftAndReturnsId(): void
    {
        $gifts = $this->createMock(GiftModel::class);
        $gifts->expects($this->once())
            ->method('insert')
            ->with($this->callback(static function (array $row): bool {
                return $row['wedding_id'] === 3
                    && $row['sender_name'] === 'Budi'
                    && $row['amount'] === 250000
                    && $row['status'] === 'pending';
            }), true)
            ->willReturn(42);

        $service = new GiftService(
            $gifts,
            $this->createMock(GiftLedgerModel::class),
            $this->createMock(WeddingStatsModel::class),
        );

        $id = $service->submit([
            'wedding_id'  => 3,
            'sender_name' => 'Budi',
            'amount'      => 250000,
        ]);

        $this->assertSame(42, $id);
    }

    public function testSubmitThrowsWhenInsertFails(): void
    {
        $gifts = $this->createMock(GiftModel::class);
        $gifts->method('insert')->willReturn(false);

        $service = new GiftService(
            $gifts,
            $this->createMock(GiftLedgerModel::class),
            $this->createMock(WeddingStatsModel::class),
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Gagal menyimpan konfirmasi hadiah.');
        $service->submit([
            'wedding_id'  => 1,
            'sender_name' => 'X',
            'amount'      => 1,
        ]);
    }

    public function testResolveRejectsInvalidAction(): void
    {
        $service = new GiftService(
            $this->createMock(GiftModel::class),
            $this->createMock(GiftLedgerModel::class),
            $this->createMock(WeddingStatsModel::class),
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Aksi hadiah tidak valid.');
        $service->resolve(1, 'maybe');
    }
}
