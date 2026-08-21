<?php

namespace Tests\Unit\Services;

use App\Services\BankNumberCrypt;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class BankNumberCryptTest extends CIUnitTestCase
{
    private BankNumberCrypt $crypt;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crypt = new BankNumberCrypt();
    }

    public function testEncryptProducesPrefixedCiphertext(): void
    {
        $cipher = $this->crypt->encrypt('1234567890');

        $this->assertTrue($this->crypt->isEncrypted($cipher));
        $this->assertStringStartsWith(BankNumberCrypt::PREFIX, $cipher);
        $this->assertNotSame('1234567890', $cipher);
    }

    public function testDecryptRoundTrip(): void
    {
        $plain = '9876543210';

        $this->assertSame($plain, $this->crypt->decrypt($this->crypt->encrypt($plain)));
    }

    public function testDecryptLeavesLegacyPlaintextUnchanged(): void
    {
        $this->assertSame('111122223333', $this->crypt->decrypt('111122223333'));
    }

    public function testEncryptIsIdempotentOnCiphertext(): void
    {
        $once = $this->crypt->encrypt('555566667777');
        $twice = $this->crypt->encrypt($once);

        $this->assertSame($once, $twice);
        $this->assertSame('555566667777', $this->crypt->decrypt($twice));
    }

    public function testEmptyStringPassthrough(): void
    {
        $this->assertSame('', $this->crypt->encrypt(''));
        $this->assertSame('', $this->crypt->decrypt(''));
    }
}
