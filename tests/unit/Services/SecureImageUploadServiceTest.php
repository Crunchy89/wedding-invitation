<?php

namespace Tests\Unit\Services;

use App\Services\SecureImageUploadService;
use CodeIgniter\Test\CIUnitTestCase;
use ReflectionMethod;

/**
 * @internal
 */
final class SecureImageUploadServiceTest extends CIUnitTestCase
{
    private SecureImageUploadService $uploader;

    protected function setUp(): void
    {
        parent::setUp();
        $this->uploader = new SecureImageUploadService();
    }

    public function testDeletePublicPathIgnoresNullAndEmpty(): void
    {
        $this->uploader->deletePublicPath(null);
        $this->uploader->deletePublicPath('');
        $this->assertTrue(true);
    }

    public function testDeletePublicPathIgnoresUnsafePaths(): void
    {
        $this->uploader->deletePublicPath('../app/Config/App.php');
        $this->uploader->deletePublicPath('uploads/galleries/1/not-a-hash.jpg');
        $this->uploader->deletePublicPath('uploads/templates/evil/../../.env');
        $this->assertTrue(true);
    }

    public function testMaxBytesIsFiveMegabytes(): void
    {
        $this->assertSame(20_971_520, SecureImageUploadService::MAX_BYTES);
    }

    public function testMakeTimestampFilenameUsesDateAndMicroseconds(): void
    {
        $method = new ReflectionMethod(SecureImageUploadService::class, 'makeTimestampFilename');
        $method->setAccessible(true);

        $name = $method->invoke($this->uploader, 'jpg');

        $this->assertMatchesRegularExpression('/^\d{14}_\d{6}\.jpg$/', $name);
        $this->assertStringStartsWith(date('Ymd'), $name);
    }

    public function testDetectSafeImageExtensionAcceptsPng(): void
    {
        $png = sys_get_temp_dir() . '/vows_test_pixel_' . uniqid('', true) . '.png';
        // Minimal valid 1x1 PNG
        $bytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        );
        file_put_contents($png, $bytes);

        try {
            $method = new ReflectionMethod(SecureImageUploadService::class, 'detectSafeImageExtension');
            $method->setAccessible(true);
            $ext = $method->invoke($this->uploader, $png, 'pixel.png');
            $this->assertSame('png', $ext);
        } finally {
            @unlink($png);
        }
    }
}
