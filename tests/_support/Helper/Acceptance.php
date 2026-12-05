<?php

declare(strict_types=1);

namespace Tests\Support\Helper;

use Codeception\Module;
use PHPUnit\Framework\SkippedWithMessageException;

// here you can define custom actions for all acceptance tests
class Acceptance extends Module
{
    public const HOST = '127.0.0.1';

    public const PORT = 8080;

    /**
     * Whether a web server is listening on the acceptance-suite address.
     */
    public static function serverIsRunning(): bool
    {
        $connected = @fsockopen(self::HOST, self::PORT, timeout: 1.0);

        if ($connected === false) {
            return false;
        }

        fclose($connected);

        return true;
    }

    /**
     * Acceptance tests need a REAL web server (PhpBrowser). Skip the test when
     * none is listening, so `composer test` (which runs all suites, FR-12.6)
     * still passes on a fresh install (AC-11). Start one with:
     *
     *     php -S 127.0.0.1:8080 -t public
     *
     * The check MUST run inside the test body: Codeception treats every
     * exception thrown from a module `_before` hook as a test ERROR, while
     * `SkippedWithMessageException` thrown from the test body is reported as
     * SKIPPED.
     */
    public static function skipIfNoServer(): void
    {
        if (!self::serverIsRunning()) {
            throw new SkippedWithMessageException(sprintf(
                'No web server on %s:%d. Start one first: php -S %s:%d -t public',
                self::HOST,
                self::PORT,
                self::HOST,
                self::PORT,
            ));
        }
    }
}
