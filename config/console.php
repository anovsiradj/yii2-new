<?php

declare(strict_types=1);

/**
 * Console application configuration (FR-2.5).
 *
 * Merge order mirrors config/web.php:
 *   1. base config (below)
 *   2. config/modules/*.php
 *   3. config/local.php — optional, merged only when present
 */

use app\components\Storage;
use yii\log\FileTarget;
use yii\rbac\DbManager;

// Path aliases (@root/@app/@webroot/@src/@storage/@tests) are registered
// by config/bootstrap.php, which the `yii` entry script requires BEFORE this
// file (§3.5) — Yii::setAlias() needs the Yii class, which is already loaded.
// @runtime and @vendor come from the runtimePath / vendorPath keys below.

$config = [
    'id' => 'yii2-new-console',
    // FR-2.3: APP_NAME becomes Yii::$app->name.
    'name' => (string) ($_ENV['APP_NAME'] ?? 'My Application'),
    'basePath' => '@app',
    'vendorPath' => '@root/vendor', // NOT app/vendor: Yii's default derives vendor from basePath
    'runtimePath' => '@root/runtime', // NOT app/runtime: same reason — runtime/ is a project-root sibling
    // Asset aliases — see config/web.php (same values, same reason).
    'aliases' => [
        '@npm' => '@vendor/npm-asset',
    ],
    'controllerNamespace' => 'app\commands',
    'controllerMap' => [
        // Migrations live in src/migrations and are loaded by path, not namespace (FR-7.1/FR-7.2).
        'migrate' => [
            'class' => yii\console\controllers\MigrateController::class,
            'migrationPath' => '@src/migrations',
        ],
        // `php yii serve` — PHP built-in web server with a router so pretty URLs
        // (/admin/...) work locally without Nginx.
        'serve' => [
            'class' => yii\console\controllers\ServeController::class,
            'docroot' => '@webroot',
            'router' => '@webroot/index.php',
        ],
    ],
    'components' => [
        'log' => [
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
            // No hard-coded charset — see config/web.php (driver-specific, NFR-4).
        ],
        'authManager' => [
            'class' => DbManager::class,
        ],
        // app/components/Storage.php — the backup command writes to
        // @storage/backups (FR-8.4/FR-8.6). The component is web-safe: it only
        // resolves path aliases.
        'storage' => [
            'class' => Storage::class,
        ],
    ],
    'params' => [
        // FR-8.6: number of database backups retained by `./yii backup/create`.
        'backup' => [
            'keep' => 7,
        ],
    ],
];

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

// Web-only component overrides must not leak into the console application:
// - `session` is not a console component (config/local.php adds one without a
//   `class`, which is valid for web where it merges with the core component);
// - the console Request has no cookies, so `cookieValidationKey` is invalid here.
unset($config['components']['session']);
unset($config['components']['request']['cookieValidationKey']);

return $config;
