<?php

declare(strict_types=1);

/**
 * Yii2 application config for codeception/module-yii2 (FR-12.5).
 *
 * Suite configs point the module here (configFile: 'config/test.php'). The
 * module requires this file whenever it (re)creates the application.
 *
 * - The boot sequence already ran (tests/_bootstrap.php): aliases exist,
 *   YII_ENV === 'test'.
 * - The db component is pointed at a disposable SQLite file under runtime/
 *   (SQLite is the tests-only backend, §6.3), prepared by
 *   Tests\Support\TestDatabase (schema + seed, once per process).
 */

use Tests\Support\TestDatabase;

require_once dirname(__DIR__) . '/tests/_support/TestDatabase.php';

TestDatabase::prepare();

$config = require __DIR__ . '/web.php';

// yii\web\Application::bootstrap() derives the @webroot/@web aliases from the
// request's entry script. codeception/module-yii2 emulates requests without a
// real $_SERVER, so the entry script cannot be determined and @webroot would
// collapse to the process CWD — breaking asset publishing. Pin both the file
// and the URL here so the test app resolves aliases exactly like production.
$config['components']['request']['scriptFile'] = dirname(__DIR__) . '/public/index.php';
$config['components']['request']['scriptUrl'] = '/index.php';

$config['id'] = 'yii2-new-tests';
$config['components']['db']['dsn'] = TestDatabase::dsn();
$config['components']['db']['username'] = null;
$config['components']['db']['password'] = null;

// The suites run without a generated cookieValidationKey too (the test
// bootstrap only needs .env to exist).
if (empty($config['components']['request']['cookieValidationKey'])) {
    $config['components']['request']['cookieValidationKey'] = 'test-cookie-validation-key-0123456789';
}

return $config;
