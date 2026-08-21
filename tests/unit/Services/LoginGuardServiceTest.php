<?php

namespace Tests\Unit\Services;

use App\Services\LoginGuardService;
use CodeIgniter\Test\CIUnitTestCase;
use Tests\Support\FakeCache;

/**
 * @internal
 */
final class LoginGuardServiceTest extends CIUnitTestCase
{
    private FakeCache $cache;
    private LoginGuardService $guard;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cache = new FakeCache();
        $this->guard = new LoginGuardService($this->cache);
    }

    public function testStatusStartsUnlockedWithFullRemainingAttempts(): void
    {
        $status = $this->guard->status('couple@example.com', '127.0.0.1');

        $this->assertFalse($status['locked']);
        $this->assertSame(0, $status['attempts']);
        $this->assertSame(LoginGuardService::MAX_ATTEMPTS, $status['remaining']);
        $this->assertSame(0, $status['retry_after']);
    }

    public function testRecordFailureIncrementsAttempts(): void
    {
        $status = $this->guard->recordFailure('Couple@Example.com', '127.0.0.1');

        $this->assertFalse($status['locked']);
        $this->assertSame(1, $status['attempts']);
        $this->assertSame(LoginGuardService::MAX_ATTEMPTS - 1, $status['remaining']);
    }

    public function testLocksAfterMaxAttempts(): void
    {
        for ($i = 0; $i < LoginGuardService::MAX_ATTEMPTS - 1; $i++) {
            $this->guard->recordFailure('couple@example.com', '10.0.0.1');
        }

        $status = $this->guard->recordFailure('couple@example.com', '10.0.0.1');

        $this->assertTrue($status['locked']);
        $this->assertSame(0, $status['remaining']);
        $this->assertTrue($this->guard->isLocked('couple@example.com', '10.0.0.1'));
        $this->assertGreaterThan(0, $status['retry_after']);
    }

    public function testClearRemovesFailuresAndLock(): void
    {
        for ($i = 0; $i < LoginGuardService::MAX_ATTEMPTS; $i++) {
            $this->guard->recordFailure('couple@example.com', '10.0.0.2');
        }
        $this->assertTrue($this->guard->isLocked('couple@example.com', '10.0.0.2'));

        $this->guard->clear('couple@example.com', '10.0.0.2');

        $this->assertFalse($this->guard->isLocked('couple@example.com', '10.0.0.2'));
        $status = $this->guard->status('couple@example.com', '10.0.0.2');
        $this->assertSame(0, $status['attempts']);
    }

    public function testEmailNormalizationIsCaseInsensitive(): void
    {
        $this->guard->recordFailure('A@B.com', '1.1.1.1');
        $status = $this->guard->status('a@b.com', '1.1.1.1');

        $this->assertSame(1, $status['attempts']);
    }
}
