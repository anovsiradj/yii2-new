<?php

declare(strict_types=1);

/**
 * Path aliases (§3.5 of the SRS).
 *
 * This file is a SIDE-EFFECT script required by the entry scripts AFTER
 * `vendor/yiisoft/yii2/Yii.php` (Yii::setAlias() needs the Yii class) and
 * BEFORE the config files. It must NOT:
 *   - require vendor/autoload.php (entry script did),
 *   - load .env (entry script did),
 *   - define YII_DEBUG / YII_ENV (entry script did, before Yii.php),
 *   - require Yii.php itself,
 *   - return anything.
 */

$root = dirname(__DIR__);

// --- Aliases (FR-13.2: one comment per alias) --------------------------------
// @root — project root; base for every other alias (custom, not a Yii default).
Yii::setAlias('@root', $root);
// @app — runtime application code: controllers, models, services, modules.
// (Set explicitly: Yii would otherwise derive it from the config directory.)
Yii::setAlias('@app', $root . '/app');
// @webroot — the web docroot; the ONLY web-accessible directory (NFR-1).
Yii::setAlias('@webroot', $root . '/public');
// @src — supporting material: migrations, asset sources, static files.
Yii::setAlias('@src', $root . '/src');
// @storage — durable data: uploads, backups; survives deploys (FR-8).
Yii::setAlias('@storage', $root . '/storage');
// @tests — Codeception test suites.
Yii::setAlias('@tests', $root . '/tests');
// @runtime / @vendor / @npm are NOT set here — they come from the config files:
// `runtimePath => '@root/runtime'` and `vendorPath => '@root/vendor'` (Yii's
// defaults derive them from basePath = @app → app/runtime and app/vendor,
// which is wrong for this layout), plus the `aliases` key, which maps @npm to
// '@vendor/npm-asset' (Yii's default points at app/node_modules).

// @web from APP_URL — used by console commands that generate URLs.
// In web requests, yii\web\Request::init() overrides this with the derived
// base URL, so the value here only affects console (§3.5 note).
if (!empty($_ENV['APP_URL'])) {
	Yii::setAlias('@web', rtrim((string) $_ENV['APP_URL'], '/'));
}

Yii::$container->set(yii\bootstrap5\ActiveForm::class, [
	'enableAjaxValidation' => false,
	'validateOnChange' => false,
	'validateOnBlur' => false,
	'clientScript' => ['class' => \yii\jquery\widgets\ActiveFormClientScript::class],
]);
