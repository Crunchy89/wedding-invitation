<?php

namespace Tests\Unit\Services;

use CodeIgniter\Test\CIUnitTestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;

/**
 * Ensures every app service has a class-level PHPDoc block.
 *
 * @internal
 */
final class ServiceDocblockTest extends CIUnitTestCase
{
    public function testAllServicesHaveClassDocblocks(): void
    {
        $root = APPPATH . 'Services';
        $missing = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root)
        );

        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $relative = str_replace($root . DIRECTORY_SEPARATOR, '', $file->getPathname());
            $class    = 'App\\Services\\' . str_replace(
                [DIRECTORY_SEPARATOR, '.php'],
                ['\\', ''],
                $relative
            );

            if (! class_exists($class)) {
                require_once $file->getPathname();
            }

            $ref = new ReflectionClass($class);
            if ($ref->getDocComment() === false) {
                $missing[] = $class;
            }
        }

        $this->assertSame([], $missing, 'Services missing class PHPDoc: ' . implode(', ', $missing));
    }
}
