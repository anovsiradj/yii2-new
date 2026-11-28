<?php

declare(strict_types=1);

namespace Tests\Functional;

use Tests\Support\FunctionalTester;

/**
 * Functional test for the default SiteController::actionIndex() (FR-11.3).
 */
final class SiteCest
{
    public function welcomePageRenders(FunctionalTester $I): void
    {
        $I->amOnPage('/');
        $I->seeResponseCodeIs(200);
        $I->see('Congratulations!');
        $I->see('anovsiradj/yii2-new');
    }

    public function publicLoginPageRenders(FunctionalTester $I): void
    {
        $I->amOnPage('/site/login');
        $I->seeResponseCodeIs(200);
        $I->seeElement('#login-form');
    }
}
