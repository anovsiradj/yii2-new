<?php

declare(strict_types=1);

/**
 * Web entry point (§3.5). public/ is the ONLY web-accessible directory (NFR-1);
 * point the vhost DocumentRoot here.
 */

$root = dirname(__DIR__);

// 1. Autoload
require $root . '/vendor/autoload.php';

// 2. Load .env with symfony/dotenv — .env always exists (composer install copies it)
//    The env key is YII_ENV, so the .env.local / .env.<env> layering follows it.
(new Symfony\Component\Dotenv\Dotenv())->loadEnv($root . '/.env', 'YII_ENV');

// 3. Yii2 environment constants — must be defined before Yii.php
//    The env vars use the Yii2 constant names; $_ENV is the only source.
//    These are guaranteed undefined here (fresh PHP process, autoload does
//    not define them), so no `defined()` guard is needed.
define('YII_DEBUG', filter_var($_ENV['YII_DEBUG'] ?? '0', FILTER_VALIDATE_BOOL));
define('YII_ENV', $_ENV['YII_ENV'] ?? 'prod');

// 4. Yii2 base
require $root . '/vendor/yiisoft/yii2/Yii.php';

// 5. Path aliases
require $root . '/config/bootstrap.php';

// 6. Config
$config = require $root . '/config/web.php';

(new yii\web\Application($config))->run();
