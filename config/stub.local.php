<?php

declare(strict_types=1);

/**
 * stub.local.php — tracked PRESET for config/local.php (FR-2.6).
 *
 * config/local.php is OPTIONAL: the app merges it only when the file exists,
 * and the template never creates it. Copy this preset yourself when you need
 * local overrides:
 *
 *     cp config/stub.local.php config/local.php
 *
 * The copy is gitignored (see config/.gitignore) and holds the
 * environment-specific overrides.
 *
 * The CSRF / cookie validation key does NOT live here — it comes from the
 * YII_REQUEST_COOKIEVALIDATIONKEY env variable (FR-2.9/NFR-1).
 */
return [
    'components' => [
        // 'db' => [
        //     'dsn' => 'mysql:host=127.0.0.1;port=3306;dbname=myapp',
        //     'username' => 'root',
        //     'password' => '',
        // ],
    ],
];
