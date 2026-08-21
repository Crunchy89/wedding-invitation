<?php

namespace Tests\Unit\Services;

use App\Services\AuthService;
use App\Services\LoginGuardService;
use CodeIgniter\Test\CIUnitTestCase;
use Tests\Support\FakeCache;

/**
 * @internal
 */
final class AuthServiceTest extends CIUnitTestCase
{
    private AuthService $auth;

    protected function setUp(): void
    {
        parent::setUp();
        $this->auth = new AuthService(new LoginGuardService(new FakeCache()));
        session()->remove([
            'admin_logged_in', 'admin_id', 'admin_name', 'admin_email', 'admin_role', 'wedding_id',
            'owner_logged_in', 'owner_id', 'owner_name', 'owner_email', 'owner_role',
        ]);
    }

    public function testCheckRequiresCoupleSession(): void
    {
        $this->assertFalse($this->auth->check());

        session()->set([
            'admin_logged_in' => true,
            'admin_role'      => 'couple',
        ]);
        $this->assertTrue($this->auth->check());
    }

    public function testCheckOwnerRequiresOwnerSession(): void
    {
        $this->assertFalse($this->auth->checkOwner());

        session()->set([
            'owner_logged_in' => true,
            'owner_role'      => 'owner',
        ]);
        $this->assertTrue($this->auth->checkOwner());
    }

    public function testLogoutClearsCoupleAndOwnerKeys(): void
    {
        session()->set([
            'admin_logged_in' => true,
            'admin_id'        => 1,
            'admin_role'      => 'couple',
            'owner_logged_in' => true,
            'owner_id'        => 2,
            'owner_role'      => 'owner',
        ]);

        $this->auth->logout();

        $this->assertNull(session('admin_logged_in'));
        $this->assertNull(session('owner_logged_in'));
        $this->assertNull(session('admin_id'));
        $this->assertNull(session('owner_id'));
    }

    public function testCoupleIsActiveFalseWithoutUser(): void
    {
        $this->assertFalse($this->auth->coupleIsActive(0));
    }

    public function testLockStatusDelegatesToGuard(): void
    {
        $status = $this->auth->lockStatus('a@b.com', '127.0.0.1');

        $this->assertArrayHasKey('locked', $status);
        $this->assertArrayHasKey('remaining', $status);
        $this->assertFalse($status['locked']);
    }
}
