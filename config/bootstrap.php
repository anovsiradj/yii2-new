<?php

declare(strict_types=1);

/**
 * Aliases + DSN normalization (§3.5 of the SRS).
 *
 * This file is a SIDE-EFFECT script required by the entry scripts AFTER
 * `vendor/yiisoft/yii2/Yii.php` (Yii::setAlias() needs the Yii class) and
 * BEFORE the config files. It must NOT:
 *   - require vendor/autoload.php (entry script did),
 *   - load .env / stub.env (entry script did),
 *   - define YII_DEBUG / YII_ENV (entry script did, before Yii.php),
 *   - require Yii.php itself,
 *   - return anything.
 *
 * DSN normalization lives here (Option A) so web and console share one code path.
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

// --- DB name normalization (FR-2.8): DB_DBNAME > DB_NAME > DB_DATABASE -------
// An EMPTY value does not count as "set": DB_NAME="" must fall through to
// DB_DATABASE instead of winning with an empty name.
if (empty($_ENV['DB_DBNAME'])) {
    $_ENV['DB_DBNAME'] = !empty($_ENV['DB_NAME'])
        ? (string) $_ENV['DB_NAME']
        : (string) ($_ENV['DB_DATABASE'] ?? '');
}

// --- DSN (FR-2.9): used verbatim if set and non-empty; built from parts if not.
// The developer keeps DB_DSN and the name variable consistent (stub.env comment).
if (empty($_ENV['DB_DSN'])) {
    $_ENV['DB_DSN'] = sprintf(
        'mysql:host=%s;port=%s;dbname=%s',
        $_ENV['DB_HOST'] ?? '127.0.0.1',
        $_ENV['DB_PORT'] ?? '3306',
        $_ENV['DB_DBNAME']
    );
} elseif (!empty($_ENV['DB_DBNAME']) && preg_match('/(?:^|;)dbname=(?:;|$)/', $_ENV['DB_DSN'])) {
    // Repair case: symfony/dotenv expands ${DB_DBNAME} while PARSING .env —
    // long before this file can normalize DB_NAME/DB_DATABASE into DB_DBNAME.
    // A developer who used DB_NAME instead of DB_DBNAME therefore ends up with
    // a DSN whose dbname is empty. Fill it in from the normalized name; every
    // other (valid) DSN stays verbatim (FR-2.9).
    $_ENV['DB_DSN'] = preg_replace_callback(
        '/(^|;)dbname=(;|$)/',
        static fn (array $m): string => $m[1] . 'dbname=' . $_ENV['DB_DBNAME'] . $m[2],
        $_ENV['DB_DSN']
    );
}
