<?php

declare(strict_types=1);

/**
 * 零依赖测试运行器：直接执行 tests/ 下的 PHPUnit 风格测试类。
 * 用法: php tests/run.php
 * 安装 phpunit 后也可用 vendor/bin/phpunit 运行同一套测试。
 */

namespace PHPUnit\Framework {
    class AssertionFailedError extends \Exception
    {
    }

    class TestCase
    {
        public function assertTrue(bool $condition, string $message = ''): void
        {
            if ($condition !== true) {
                throw new AssertionFailedError($message ?: 'Failed asserting that value is true.');
            }
        }

        public function assertFalse(bool $condition, string $message = ''): void
        {
            if ($condition !== false) {
                throw new AssertionFailedError($message ?: 'Failed asserting that value is false.');
            }
        }

        public function assertSame(mixed $expected, mixed $actual, string $message = ''): void
        {
            if ($expected !== $actual) {
                throw new AssertionFailedError(sprintf(
                    '%sFailed asserting that %s is identical to %s.',
                    $message ? $message . ' ' : '',
                    var_export($actual, true),
                    var_export($expected, true)
                ));
            }
        }

        public function assertStringContainsString(string $needle, string $haystack, string $message = ''): void
        {
            if (!str_contains($haystack, $needle)) {
                throw new AssertionFailedError(sprintf(
                    '%sFailed asserting that "%s" contains "%s".',
                    $message ? $message . ' ' : '',
                    $haystack,
                    $needle
                ));
            }
        }
    }
}

namespace {
    require_once __DIR__ . '/../vendor/autoload.php';
    require_once __DIR__ . '/EpcCodecTest.php';

    $class = \Mickeywaugh\Gs1\Tests\EpcCodecTest::class;
    $reflection = new \ReflectionClass($class);
    $passed = 0;
    $failed = 0;

    foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
        if (!str_starts_with($method->getName(), 'test')) {
            continue;
        }

        $cases = [[]];
        $doc = $method->getDocComment();
        if ($doc !== false && preg_match('/@dataProvider\s+(\w+)/', $doc, $m)) {
            $cases = $class::{$m[1]}();
        }

        foreach ($cases as $index => $args) {
            $label = $method->getName() . (count($cases) > 1 ? " #{$index}" : '');
            try {
                $method->invokeArgs(new $class(), $args);
                $passed++;
            } catch (\Throwable $e) {
                $failed++;
                echo "[FAIL] {$label}: {$e->getMessage()}\n";
            }
        }
    }

    echo "\nTests: {$passed} passed, {$failed} failed\n";
    exit($failed === 0 ? 0 : 1);
}
