<?php

declare(strict_types=1);

namespace app\modules\admin\controllers;

use Yii;
use yii\filters\AccessControl;

/**
 * Base controller for ALL admin-module controllers (FR-10.3/FR-4.4).
 *
 * - Enforces RBAC: every action requires the `admin` role (permission mapping:
 *   admin/default/index -> `admin/default/index`, module-wide -> `admin/*`).
 * - Sends anonymous users to the admin login page, which lives inside the
 *   admin session realm.
 */
abstract class BaseController extends \yii\web\Controller
{
    public function init(): void
    {
        parent::init();
        // Failed access checks inside the module must return to the admin login,
        // not to the public site's login page.
        Yii::$app->user->loginUrl = ['admin/default/login'];
    }

    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    // Guests may only reach the login action.
                    ['actions' => ['login'], 'allow' => true, 'roles' => ['?']],
                    // Logout stays available to any authenticated user.
                    ['actions' => ['logout'], 'allow' => true, 'roles' => ['@']],
                    // Everything else requires the `admin` RBAC role (FR-10.3).
                    // Authenticated non-admins get 403 here (AC-10).
                    ['allow' => true, 'roles' => ['admin']],
                ],
            ],
        ];
    }

    /**
     * FALLBACK session-name guard (FR-4.4).
     *
     * Module::bootstrap() sets the admin session name before the session opens.
     * If some code opened the session earlier (debug toolbar, misordered
     * bootstrap, ...), the name can no longer be switched globally — PHP ignores
     * renaming of an active session. As a safety net this re-applies the admin
     * name at the start of every admin action, and forces the next request in
     * this realm to adopt it.
     */
    public function beforeAction($action): bool
    {
        $expected = $this->module->params['sessionName']
            ?? (($_ENV['APP_CODE'] ?? 'app') . '_admin_session');
        $session = Yii::$app->session;

        if (!$session->getIsActive()) {
            // The session has not opened yet — this is the normal path: the
            // admin realm is adopted before the first session write.
            $session->setName($expected);
        } elseif ($session->getName() !== $expected) {
            // FALLBACK (FR-4.4): something opened the PUBLIC session earlier in
            // this request. PHP cannot rename an active session, so it is closed
            // first; the admin realm then starts its own session with its own
            // cookie, while the public session keeps its data.
            $session->close();
            $session->setName($expected);
        }

        return parent::beforeAction($action);
    }
}
