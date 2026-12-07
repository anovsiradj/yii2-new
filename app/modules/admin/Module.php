<?php

declare(strict_types=1);

namespace app\modules\admin;

use yii\base\BootstrapInterface;
use yii\web\Application as WebApplication;

/**
 * Admin module — the application boundary example (FR-3.1..FR-3.4).
 *
 * A module is a sub-application inside the main app: its own controllers,
 * views, assets and session realm, mounted under its own URL prefix. How a
 * project later promotes a module to a standalone application is a
 * deployment decision of the project — the template ships the boundary, not
 * a splitting guide.
 *
 * This module implements BootstrapInterface so it participates in the
 * application bootstrap phase (registered under `bootstrap` in config/web.php),
 * which runs BEFORE the request and BEFORE the session opens (FR-4.2).
 */
class Module extends \yii\base\Module implements BootstrapInterface
{
    /**
     * {@inheritdoc}
     */
    public $controllerNamespace = 'app\modules\admin\controllers';

    /**
     * {@inheritdoc}
     *
     * The admin module owns its layout: app/modules/admin/views/layouts/main.php.
     * Without it, Yii2 falls back to the application layout (the public one),
     * whose navbar logs out the PUBLIC realm (/site/logout) — the admin could
     * not log out — and which registers the public assets instead of
     * AdminAsset (NFR-2).
     */
    public $layout = 'main';

    /**
     * {@inheritdoc}
     */
    public $defaultRoute = 'default';

    public function bootstrap($app): void
    {
        if (!$app instanceof WebApplication) {
            return; // console app: no session, no URL rules to add.
        }

        // --- Session isolation (FR-4.1/FR-4.2/FR-4.3) ---------------------------
        // The admin realm owns a separate session cookie (${APP_CODE}_admin_session).
        // The name must be set BEFORE the session opens — and ONLY for requests
        // that actually target this module: renaming on every request would pull
        // the public site into the admin realm, while the requirement is that
        // BOTH sessions coexist in the same browser without collision.
        if ($this->handlesRequest($app)) {
            if ($app->has('session') && !$app->session->getIsActive()) {
                $app->session->setName(
                    $this->params['sessionName']
                        ?? (($_ENV['APP_CODE'] ?? 'app') . '_admin_session')
                );
            }
            // FALLBACK (FR-4.4): if something opened the session before this point,
            // app\modules\admin\controllers\BaseController::beforeAction() re-applies
            // the name (PHP allows renaming between requests, not mid-session).

            // --- Identity cookie isolation (FR-2.4, FR-4.5) -------------------------
            // The auto-login cookie is a SECOND channel that carries the identity
            // across requests: a shared name would re-authenticate the admin in the
            // public realm (and vice versa), even with separate session cookies.
            // The admin realm therefore owns `${APP_CODE}_admin_identity`, while the
            // public site keeps `${APP_CODE}_identity`.
            $app->user->identityCookie['name'] = $this->params['identityCookieName']
                ?? (($_ENV['APP_CODE'] ?? 'app') . '_admin_identity');
        }

        // --- URL rules (FR-3.3) ---------------------------------------------------
        $app->urlManager->addRules([
            'admin' => 'admin/default/index',
            'admin/<controller:\w+>/<action:\w+>' => 'admin/<controller>/<action>',
        ], false);

        // --- RBAC (FR-10.2/FR-10.3/FR-10.4) --------------------------------------
        // Route permissions (`admin/*`, `admin/<controller>/<action>`) are seeded by
        // `./yii rbac/init` (FR-10.2). Enforcement happens via AccessControl on the
        // module's base controller (FR-10.3):
        // app\modules\admin\controllers\BaseController.
    }

    /**
     * Whether the current request targets this module (e.g. /admin, /admin/user/index).
     *
     * The admin session realm is entered by URL prefix, so the module can decide
     * in the bootstrap phase — before routing and before the session opens —
     * whether this request belongs to the admin realm (FR-4.2).
     *
     * The raw REQUEST_URI is used on purpose: yii\web\Request::getPathInfo()
     * throws when the URI cannot be resolved (console, early bootstrap, tests
     * without a request context), and this check must never break the boot.
     */
    private function handlesRequest(WebApplication $app): bool
    {
        $prefix = $this->getUniqueId(); // 'admin' — the module id in the URL
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $path = trim((string) (parse_url($uri, PHP_URL_PATH) ?: ''), '/');

        // The app may be served under a sub-directory (baseUrl), e.g.
        // '/myapp/public/admin/...'. The module prefix lives AFTER the baseUrl,
        // so it has to be stripped first — otherwise the admin realm would never
        // be detected and the identity cookie would stay the public one (FR-4.5).
        $baseUrl = trim((string) $app->getRequest()->getBaseUrl(), '/');
        if ($baseUrl !== '' && ($path === $baseUrl || str_starts_with($path, $baseUrl . '/'))) {
            $path = trim(substr($path, strlen($baseUrl)), '/');
        }

        return $path === $prefix || str_starts_with($path, $prefix . '/');
    }
}
