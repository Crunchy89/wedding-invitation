<?php

namespace Tests\Unit\Services;

use App\Models\PasswordResetTokenModel;
use App\Models\UserModel;
use App\Models\WeddingModel;
use App\Services\MailService;
use App\Services\PasswordResetService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class PasswordResetServiceTest extends CIUnitTestCase
{
    private function makeService(): PasswordResetService
    {
        return new PasswordResetService(
            $this->createMock(UserModel::class),
            $this->createMock(WeddingModel::class),
            $this->createMock(PasswordResetTokenModel::class),
            $this->createMock(MailService::class),
        );
    }

    public function testFindValidTokenRejectsEmptyToken(): void
    {
        $this->assertNull($this->makeService()->findValidToken(''));
    }

    public function testFindValidTokenRejectsShortToken(): void
    {
        $this->assertNull($this->makeService()->findValidToken(str_repeat('a', 31)));
    }

    public function testRequestResetIsQuietWhenUserMissing(): void
    {
        $users = $this->createMock(UserModel::class);
        $users->method('findCoupleByEmail')->willReturn(null);

        $mail = $this->createMock(MailService::class);
        $mail->expects($this->never())->method('sendPasswordReset');

        $service = new PasswordResetService(
            $users,
            $this->createMock(WeddingModel::class),
            $this->createMock(PasswordResetTokenModel::class),
            $mail,
        );

        $service->requestReset('nobody@example.com');
        $this->assertTrue(true);
    }

    public function testTokenTtlIsSixtyMinutes(): void
    {
        $this->assertSame(60, PasswordResetService::TOKEN_TTL_MINUTES);
    }
}
