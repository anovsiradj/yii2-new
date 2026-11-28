<?php

declare(strict_types=1);

namespace Tests\Acceptance;

use Tests\Support\AcceptanceTester;
use Tests\Support\Helper\Acceptance;

/**
 * Acceptance smoke test. Requires a running web server:
 *
 *     php -S 127.0.0.1:8080 -t public
 *
 * Run with: vendor/bin/codecept run acceptance
 */
final class HomeCest
{
    public function homePage(AcceptanceTester $I): void
    {
        Acceptance::skipIfNoServer();

        $I->amOnPage('/');
        $I->see('Congratulations!');
    }
}
