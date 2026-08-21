<?php

namespace Tests\Unit\Services;

use App\Services\AuditService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class AuditServiceTest extends CIUnitTestCase
{
    private AuditService $audit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->audit = new AuditService();
    }

    public function testEntityLabelUsesKnownMapping(): void
    {
        $this->assertSame('Pesanan', $this->audit->entityLabel('order'));
        $this->assertSame('Hadiah', $this->audit->entityLabel('gift'));
    }

    public function testEntityLabelFallsBackToUcfirst(): void
    {
        $this->assertSame('Custom', $this->audit->entityLabel('custom'));
    }

    public function testActionLabelUsesKnownMapping(): void
    {
        $this->assertSame('Masuk', $this->audit->actionLabel('login'));
        $this->assertSame('Dikonfirmasi', $this->audit->actionLabel('confirmed'));
    }

    public function testActionLabelFallsBackWithSpaces(): void
    {
        $this->assertSame('Foo bar', $this->audit->actionLabel('foo_bar'));
    }

    public function testTrackedEntitiesIncludeCoreDomains(): void
    {
        $this->assertContains('order', AuditService::TRACKED_ENTITIES);
        $this->assertContains('auth', AuditService::TRACKED_ENTITIES);
        $this->assertContains('gift', AuditService::TRACKED_ENTITIES);
        $this->assertContains('rsvp', AuditService::TRACKED_ENTITIES);
    }
}
