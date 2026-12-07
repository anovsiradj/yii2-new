<?php

declare(strict_types=1);

/**
 * Web application configuration (FR-2.5).
 *
 * Merge order:
 *   1. base config (below)
 *   2. config/modules/*.php — module configuration fragments
 *   3. config/local.php     — optional overrides, merged only when present
 */

use app\components\Storage;
use app\models\User;
use app\modules\admin\Module;
use app\services\PostService;
use yii\caching\FileCache;
use yii\log\FileTarget;
use yii\rbac\DbManager;

// Aliases are already registered by config/bootstrap.php (required by the
// entry scripts BEFORE this file — §3.5). This file is a pure config array.
$code = (string) ($_ENV['APP_CODE'] ?? 'app');

// Asset publishing flags (NFR-2). The defaults are disk-efficient: assets
// are published as SYMLINKS, so nothing is duplicated on disk and a source
// edit is visible immediately. `forceCopy` therefore stays off; it is only
// turned on automatically when `linkAssets` is disabled, because without
// symlinks the published copy has to be refreshed by hand.
// Each flag can be overridden per deployment through the environment.
$linkAssets = (int) ($_ENV['YII_ASSETMANAGER_LINKASSETS'] ?? 1) === 1;
$forceCopy = (int) ($_ENV['YII_ASSETMANAGER_FORCECOPY'] ?? ($linkAssets ? 0 : 1)) === 1;
$appendTimestamp = (int) ($_ENV['YII_ASSETMANAGER_APPENDTIMESTAMP'] ?? 1) === 1;

$config = [
    'id' => 'yii2-new',
    // FR-2.3: APP_NAME becomes Yii::$app->name.
    'name' => (string) ($_ENV['APP_NAME'] ?? 'My Application'),
    'basePath' => '@app',          // app/ is the runtime code root (alias in bootstrap.php)
    'vendorPath' => '@root/vendor', // NOT app/vendor: Yii's default derives vendor from basePath
    'runtimePath' => '@root/runtime', // NOT app/runtime: same reason — runtime/ is a project-root sibling
    // Asset aliases: Yii's default points @npm at app/node_modules, but the
    // packages installed via asset-packagist live in vendor/npm-asset.
    // Applied by Module::setAliases() AFTER preInit().
    'aliases' => [
        '@npm' => '@vendor/npm-asset',
    ],
    'bootstrap' => ['log', 'admin'], // `admin` is bootstrapped so Module::bootstrap() runs
                                     // before the request (and before the session opens).
    'components' => [
        'request' => [
            // CSRF validation is enabled by default (NFR-1).
            // The key comes from .env (YII_REQUEST_COOKIEVALIDATIONKEY); the
            // composer script appends a random one on create-project.
            'cookieValidationKey' => (string) ($_ENV['YII_REQUEST_COOKIEVALIDATIONKEY'] ?? ''),
        ],
        'session' => [
            // Public session realm: `${APP_CODE}_session` (FR-2.4/FR-4.1). The admin
            // module overrides it per-request; see app/modules/admin/Module.php.
            'name' => $code . '_session',
        ],
        'cache' => [
            'class' => FileCache::class,
            // FR-2.4: cache keys are prefixed with APP_CODE so multiple apps can
            // share one cache directory (e.g. /tmp) without colliding.
            'keyPrefix' => $code,
        ],
        'user' => [
            'identityClass' => User::class,
            'enableAutoLogin' => true,
            'loginUrl' => ['site/login'],
            // FR-2.4: the auto-login cookie is APP_CODE-prefixed so the admin module
            // (its own realm) never shares identities with the public site. The admin
            // realm overrides the name per-request — see app/modules/admin/Module.php.
            'identityCookie' => ['name' => $code . '_identity'],
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => FileTarget::class,
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'db' => [
            'class' => yii\db\Connection::class,
            // The DSN is used verbatim — there is no builder (FR-2.8).
            'dsn' => (string) ($_ENV['DB_DSN'] ?? ''),
            'username' => (string) ($_ENV['DB_USERNAME'] ?? ''),
            'password' => (string) ($_ENV['DB_PASSWORD'] ?? ''),
            // No hard-coded charset: `utf8mb4` is MySQL/MariaDB-specific and
            // PostgreSQL's PDO driver maps `charset` to client_encoding, which
            // rejects utf8mb4. Yii applies `SET NAMES utf8mb4` for MySQL on its
            // own and leaves PostgreSQL on the server default (NFR-4).
        ],
        'authManager' => [
            'class' => DbManager::class,
        ],
        // app/components/Storage.php — uploads and backups live under @storage (FR-8.4).
        'storage' => [
            'class' => Storage::class,
        ],
        // Services are plain PHP classes wired through the container (FR-5.1).
        'postService' => [
            'class' => PostService::class,
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            // FR-2.3: APP_URL is the canonical host of the application. It also
            // lets the console application build absolute URLs, which Yii2
            // refuses to do without a configured hostInfo.
            'hostInfo' => (string) ($_ENV['APP_URL'] ?? '') ?: null,
            'rules' => [],
        ],
        // NFR-2: disk-efficient asset publishing.
        //   linkAssets      = true  → published as symlinks (no copy on disk)
        //   forceCopy       = false → never re-copy (moot while linkAssets is on)
        //   appendTimestamp = true  → ?v=<mtime> on every asset URL (cache busting)
        //   dirMode/fileMode= 0777  → the web-server user may always write
        'assetManager' => [
            'forceCopy' => $forceCopy,
            'linkAssets' => $linkAssets,
            'appendTimestamp' => $appendTimestamp,
            'dirMode' => 0777,
            'fileMode' => 0777,
        ],
    ],
    'modules' => [
        // The admin module is the application boundary example (FR-3.1/FR-3.2).
        // Its configuration fragment lives in config/modules/admin.php.
        'admin' => [
            'class' => Module::class,
        ],
    ],
    'params' => [],
];

// Gii (§6.1 note): dev-only code generator. Not installed in production
// (`--no-dev`) and not enabled when YII_ENV=prod.
if (YII_ENV !== 'prod' && class_exists(yii\gii\Module::class)) {
    $config['modules']['gii'] = ['class' => yii\gii\Module::class];
}

// config/modules/*.php — module configuration fragments (FR-2.5).
$moduleConfigs = glob(__DIR__ . '/modules/*.php', GLOB_NOSORT) ?: [];
sort($moduleConfigs);
foreach ($moduleConfigs as $file) {
    $config = yii\helpers\ArrayHelper::merge($config, require $file);
}

// config/local.php — optional overrides, merged only when the file exists
// (FR-2.6). It is gitignored and never created by the template.
if (is_file(__DIR__ . '/local.php')) {
    $config = yii\helpers\ArrayHelper::merge($config, require __DIR__ . '/local.php');
}

// cookieValidationKey — from .env (YII_REQUEST_COOKIEVALIDATIONKEY, appended by
// the composer script on create-project). It is optional in development (a
// placeholder is used) but fatal in production: it must be a random secret,
// never a shipped constant (NFR-1).
if (($config['components']['request']['cookieValidationKey'] ?? '') === '') {
    if (YII_ENV === 'prod') {
        throw new yii\base\InvalidConfigException(
            'YII_REQUEST_COOKIEVALIDATIONKEY is empty. Set it in .env (NFR-1).'
        );
    }

    $config['components']['request']['cookieValidationKey'] = 'insecure-dev-key';
}

return $config;
