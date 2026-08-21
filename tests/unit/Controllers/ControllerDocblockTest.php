<?php

namespace Tests\Unit\Controllers;

use CodeIgniter\Test\CIUnitTestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;

/**
 * Ensures every app controller has a class-level PHPDoc block.
 *
 * @internal
 */
final class ControllerDocblockTest extends CIUnitTestCase
{
    public function testAllControllersHaveClassDocblocks(): void
    {
        $root = APPPATH . 'Controllers';
        $missing = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root)
        );

        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $relative = str_replace($root . DIRECTORY_SEPARATOR, '', $file->getPathname());
            $class    = 'App\\Controllers\\' . str_replace(
                [DIRECTORY_SEPARATOR, '.php'],
                ['\\', ''],
                $relative
            );

            if (! class_exists($class)) {
                require_once $file->getPathname();
            }

            $ref = new ReflectionClass($class);
            if ($ref->isAnonymous()) {
                continue;
            }

            if ($ref->getDocComment() === false) {
                $missing[] = $class;
            }
        }

        $this->assertSame([], $missing, 'Controllers missing class PHPDoc: ' . implode(', ', $missing));
    }
}
