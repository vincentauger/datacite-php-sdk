<?php

declare(strict_types=1);

use Tests\BaseTest;

pest()->extend(BaseTest::class);

/**
 * Run $callback with zend.assertions set to $mode ('1' on, '0' off), then restore it.
 *
 * zend.assertions can only be switched at runtime when PHP started with it at 0 or 1, not -1.
 */
function withAssertions(string $mode, callable $callback): mixed
{
    $previous = ini_get('zend.assertions');

    if ($previous === '-1' || $previous === false) {
        test()->markTestSkipped('zend.assertions is -1 (production mode) and cannot be switched at runtime');
    }

    ini_set('zend.assertions', $mode);

    try {
        expect(ini_get('zend.assertions'))->toBe($mode);

        return $callback();
    } finally {
        ini_set('zend.assertions', $previous);
    }
}
