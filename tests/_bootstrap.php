<?php

declare(strict_types=1);

/**
 * Codeception global bootstrap (FR-12.4) — the SAME boot sequence as the entry
 * scripts (§3.5): autoload → dotenv → YII_* constants → Yii.php → bootstrap.php.
 *
 * YII_ENV=test is forced here before the constants are defined, so every suite
 * runs with YII_ENV='test' (the value is set by the test harness, not by .env).
 * No application is created here; codeception/module-yii2 boots the app itself
 * from config/test.php (FR-12.5).
 */

$root = dirname(__DIR__);

// Test runs as YII_ENV=test regardless of what .env says.
// $_ENV is the only source — no $_SERVER fallback.
$_ENV['YII_ENV'] = 'test';

// 1. Autoload
require $root . '/vendor/autoload.php';

// 2. Load .env (same step as the entry scripts — .env always exists)
(new Symfony\Component\Dotenv\Dotenv())->loadEnv($root . '/.env', 'YII_ENV');

// 3. Yii2 environment constants — must be defined before Yii.php.
//    Guaranteed undefined here (fresh PHP process), so no `defined()` guard.
define('YII_DEBUG', true);
define('YII_ENV', 'test');

// 4. Yii2 base
require $root . '/vendor/yiisoft/yii2/Yii.php';

// 5. Path aliases
require $root . '/config/bootstrap.php';
