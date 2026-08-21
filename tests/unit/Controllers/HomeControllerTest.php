<?php

namespace Tests\Unit\Controllers;

use App\Controllers\Home;
use CodeIgniter\Test\CIUnitTestCase;
use ReflectionClass;

/**
 * Lightweight controller documentation / structure checks (no DB).
 *
 * @internal
 */
final class HomeControllerTest extends CIUnitTestCase
{
    public function testHomeControllerExposesIndexAction(): void
    {
        $this->assertTrue(method_exists(Home::class, 'index'));
    }

    public function testHomeControllerHasClassDocblock(): void
    {
        $doc = (new ReflectionClass(Home::class))->getDocComment();
        $this->assertNotFalse($doc);
        $this->assertStringContainsString('marketing', strtolower($doc));
    }
}
