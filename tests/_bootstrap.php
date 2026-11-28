<?php

declare(strict_types=1);

/**
 * Codeception global bootstrap (FR-12.4) — the SAME boot sequence as the entry
 * scripts (§3.5): autoload → dotenv → YII_* constants → Yii.php → bootstrap.php.
 *
 * APP_ENV=test is forced here before the constants are defined, so every suite
 * runs with YII_ENV='test' (the value is set by the test harness, not by .env).
 * No application is created here; codeception/module-yii2 boots the app itself
 * from config/test.php (FR-12.5).
 */

$root = dirname(__DIR__);

// Test runs as APP_ENV=test regardless of what .env says.
$_ENV['APP_ENV'] = 'test';
$_SERVER['APP_ENV'] = 'test';

// 1. Autoload
require $root . '/vendor/autoload.php';

// 2. Load env: prefer .env, fall back to stub.env (same fallback as entries)
if (is_file($root . '/.env')) {
    (new Symfony\Component\Dotenv\Dotenv())->loadEnv($root . '/.env');
} elseif (is_file($root . '/stub.env')) {
    (new Symfony\Component\Dotenv\Dotenv())->load($root . '/stub.env');
}

// 3. Yii2 environment constants — must be defined before Yii.php
defined('YII_DEBUG') or define('YII_DEBUG', true);
defined('YII_ENV') or define('YII_ENV', 'test');

// 4. Yii2 base
require $root . '/vendor/yiisoft/yii2/Yii.php';

// 5. Aliases + DSN normalization
require $root . '/config/bootstrap.php';
