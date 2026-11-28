<?php

declare(strict_types=1);

/**
 * Admin module configuration fragment (FR-2.5, FR-4.3).
 *
 * Merged into the application config by config/web.php and config/console.php.
 * The session name derives from APP_CODE at load time (FR-4.1/FR-4.3): the
 * mandatory APP_CODE prefix keeps multiple apps on one host from colliding.
 * The identity cookie follows the same rule (FR-2.4): the admin realm owns
 * `${APP_CODE}_admin_identity`, the public site `${APP_CODE}_identity`.
 */
return [
    'modules' => [
        'admin' => [
            'class' => app\modules\admin\Module::class,
            'params' => [
                'sessionName' => ($_ENV['APP_CODE'] ?? 'app') . '_admin_session',
                'identityCookieName' => ($_ENV['APP_CODE'] ?? 'app') . '_admin_identity',
            ],
        ],
    ],
];
