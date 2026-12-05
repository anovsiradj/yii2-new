<?php

declare(strict_types=1);

namespace Tests\Functional;

use Tests\Support\FunctionalTester;

/**
 * Admin session isolation (FR-12.3, FR-4.1..FR-4.5, AC-5/AC-10).
 *
 * The admin module must live in its own session realm: a separate cookie name,
 * set before the session opens, so admin and public sessions coexist without
 * colliding.
 */
final class AdminSessionIsolationCest
{
    /**
     * The browser cookie jar is shared across the whole suite, so every test
     * starts from a clean slate: no session cookie of either realm, no
     * identity cookie. Without this, the result of one test would leak into
     * the next one.
     */
    private function resetRealms(FunctionalTester $I): void
    {
        $I->resetCookie('myapp_session');
        $I->resetCookie('myapp_admin_session');
        $I->resetCookie('myapp_identity');
    }

    public function sessionNameDiffersPerRealm(FunctionalTester $I): void
    {
        $this->resetRealms($I);

        $I->amOnPage('/');
        $publicName = \Yii::$app->session->getName();

        $I->amOnPage('/admin/default/login');
        $adminName = \Yii::$app->session->getName();

        $I->assertStringStartsWith('myapp_session', $publicName); // ${APP_CODE}_session (FR-4.1)
        $I->assertStringStartsWith('myapp_admin', $adminName);    // ${APP_CODE}_admin_session (FR-4.1)
        $I->assertNotEquals($publicName, $adminName);
    }

    public function anonymousUserIsRedirectedToAdminLogin(FunctionalTester $I): void
    {
        $this->resetRealms($I);

        $I->amOnPage('/admin/default/index');
        $I->seeCurrentUrlEquals('/admin/default/login');
        $I->see('Admin Login');
    }

    public function adminLoginGrantsDashboardAccess(FunctionalTester $I): void
    {
        $this->resetRealms($I);

        $I->amOnPage('/admin/default/login');
        $I->submitForm('#login-form', [
            'LoginForm[username]' => 'admin@example.test',
            'LoginForm[password]' => 'admin123',
        ]);

        $I->seeCurrentUrlEquals('/admin');
        $I->see('Dashboard');
    }

    public function publicSessionStaysGuestAfterAdminLogin(FunctionalTester $I): void
    {
        $this->resetRealms($I);

        // Log in inside the ADMIN realm...
        $I->amOnPage('/admin/default/login');
        $I->submitForm('#login-form', [
            'LoginForm[username]' => 'admin@example.test',
            'LoginForm[password]' => 'admin123',
        ]);
        $I->seeCurrentUrlEquals('/admin');
        $I->assertFalse(\Yii::$app->user->isGuest);

        // ...then visit the PUBLIC site: its session is a different realm,
        // so the admin identity must not leak into it (AC-5).
        $I->amOnPage('/');
        $I->assertTrue(\Yii::$app->user->isGuest, 'Public session must not share the admin identity.');
    }

    public function publicLoginStaysInPublicRealm(FunctionalTester $I): void
    {
        $this->resetRealms($I);

        $I->amOnPage('/site/login');
        $I->submitForm('#login-form', [
            'LoginForm[username]' => 'user',
            'LoginForm[password]' => 'user123',
        ]);

        $I->assertFalse(\Yii::$app->user->isGuest);
        $I->assertStringStartsWith('myapp_session', \Yii::$app->session->getName());

        // The public identity must not open the admin module: the admin realm
        // session has no authenticated user, so we land on the admin login page.
        $I->amOnPage('/admin/default/index');
        $I->seeCurrentUrlEquals('/admin/default/login');
    }

    public function authenticatedNonAdminIsForbidden(FunctionalTester $I): void
    {
        $this->resetRealms($I);

        // Log in inside the ADMIN realm as a user WITHOUT the `admin` role.
        $I->amOnPage('/admin/default/login');
        $I->submitForm('#login-form', [
            'LoginForm[username]' => 'user',
            'LoginForm[password]' => 'user123',
        ]);

        $I->amOnPage('/admin/default/index');

        $I->seeResponseCodeIs(403); // AC-10: 403 for authenticated non-admins.
    }
}
