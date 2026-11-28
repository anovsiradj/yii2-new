<?php

declare(strict_types=1);

/**
 * Web entry point (§3.5). public/ is the ONLY web-accessible directory (NFR-1.1);
 * point the vhost DocumentRoot here.
 */

$root = dirname(__DIR__);

// 1. Autoload
require $root . '/vendor/autoload.php';

// 2. Load env with symfony/dotenv: prefer .env, fall back to stub.env
//    (for uninit installs, AC-1)
if (is_file($root . '/.env')) {
    (new Symfony\Component\Dotenv\Dotenv())->loadEnv($root . '/.env');
} elseif (is_file($root . '/stub.env')) {
    (new Symfony\Component\Dotenv\Dotenv())->load($root . '/stub.env');
}

// 3. Yii2 environment constants — must be defined before Yii.php
defined('YII_DEBUG') or define(
    'YII_DEBUG',
    filter_var($_ENV['APP_DEBUG'] ?? '0', FILTER_VALIDATE_BOOL)
);
defined('YII_ENV') or define('YII_ENV', $_ENV['APP_ENV'] ?? 'prod');

// 4. Yii2 base
require $root . '/vendor/yiisoft/yii2/Yii.php';

// 5. Aliases + DSN normalization
require $root . '/config/bootstrap.php';

// 6. Config
$config = require $root . '/config/web.php';

(new yii\web\Application($config))->run();
