<?php

namespace Tests\Unit\Models;

use CodeIgniter\Test\CIUnitTestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;

/**
 * Ensures every app model has a class-level PHPDoc block.
 *
 * @internal
 */
final class ModelDocblockTest extends CIUnitTestCase
{
    public function testAllModelsHaveClassDocblocks(): void
    {
        $root = APPPATH . 'Models';
        $missing = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root)
        );

        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $relative = str_replace($root . DIRECTORY_SEPARATOR, '', $file->getPathname());
            $class    = 'App\\Models\\' . str_replace(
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

        $this->assertSame([], $missing, 'Models missing class PHPDoc: ' . implode(', ', $missing));
    }
}
