<?php

declare(strict_types=1);

/**
 * E2E fixtures for the admin browser suite — tests/e2e/admin-browser.md.
 *
 * Usage:
 *   php tests/e2e/fixtures.php create   # admin + plain user (idempotent)
 *   php tests/e2e/fixtures.php delete   # removes both again
 *
 * The admin fixture holds the RBAC role `admin` (the same routine as
 * `php yii user/create-admin`); the plain fixture holds NO role, so the admin
 * module must answer 403 for it (AC-10).
 *
 * The script boots the console application exactly like the `yii` entry
 * script does (autoload → dotenv → YII_* constants → Yii.php → bootstrap.php),
 * so it works against the same database the browser talks to.
 */

$root = dirname(__DIR__, 2);

require $root . '/vendor/autoload.php';
(new Symfony\Component\Dotenv\Dotenv())->loadEnv($root . '/.env', 'YII_ENV');
defined('YII_DEBUG') or define('YII_DEBUG', filter_var($_ENV['YII_DEBUG'] ?? '0', FILTER_VALIDATE_BOOL));
defined('YII_ENV') or define('YII_ENV', $_ENV['YII_ENV'] ?? 'prod');
require $root . '/vendor/yiisoft/yii2/Yii.php';
require $root . '/config/bootstrap.php';

new yii\console\Application(require $root . '/config/console.php');

const ADMIN_EMAIL = 'e2e-admin@example.test';
const ADMIN_PASSWORD = 'e2e-admin-pw';
const PLAIN_EMAIL = 'e2e-plain@example.test';
const PLAIN_PASSWORD = 'e2e-plain-pw';

$action = $argv[1] ?? 'status';

if ($action === 'create') {
    app\commands\RbacController::seed();

    $admin = app\models\User::findByEmail(ADMIN_EMAIL) ?? new app\models\User();
    if ($admin->isNewRecord) {
        $admin->username = 'e2e_admin';
        $admin->email = ADMIN_EMAIL;
    }
    $admin->generateAuthKey();
    $admin->setPassword(ADMIN_PASSWORD);
    if (!$admin->save()) {
        fwrite(STDERR, 'admin fixture failed: ' . print_r($admin->getErrors(), true) . PHP_EOL);
        exit(1);
    }

    $role = Yii::$app->authManager->getRole('admin');
    if ($role !== null && Yii::$app->authManager->getAssignment('admin', (string) $admin->id) === null) {
        Yii::$app->authManager->assign($role, (string) $admin->id);
    }

    $plain = app\models\User::findByEmail(PLAIN_EMAIL) ?? new app\models\User();
    if ($plain->isNewRecord) {
        $plain->username = 'e2e_plain';
        $plain->email = PLAIN_EMAIL;
    }
    $plain->generateAuthKey();
    $plain->setPassword(PLAIN_PASSWORD);
    if (!$plain->save()) {
        fwrite(STDERR, 'plain fixture failed: ' . print_r($plain->getErrors(), true) . PHP_EOL);
        exit(1);
    }

    printf("admin fixture: %s / %s (id %d, role `admin`)\n", ADMIN_EMAIL, ADMIN_PASSWORD, $admin->id);
    printf("plain fixture: %s / %s (id %d, no role)\n", PLAIN_EMAIL, PLAIN_PASSWORD, $plain->id);

    exit(0);
}

if ($action === 'delete') {
    foreach ([ADMIN_EMAIL, PLAIN_EMAIL] as $email) {
        $user = app\models\User::findByEmail($email);
        if ($user === null) {
            printf("nothing to delete for %s\n", $email);
            continue;
        }
        // The RBAC tables have no ON DELETE CASCADE — drop the assignments first.
        Yii::$app->db->createCommand()
            ->delete('{{%auth_assignment}}', ['user_id' => (string) $user->id])
            ->execute();
        $user->delete();
        printf("deleted %s (id %d)\n", $email, $user->id);
    }

    exit(0);
}

// status
foreach ([ADMIN_EMAIL, PLAIN_EMAIL] as $email) {
    $user = app\models\User::findByEmail($email);
    if ($user === null) {
        printf("%s: (missing)\n", $email);
        continue;
    }
    $roles = array_keys(Yii::$app->authManager->getAssignments((string) $user->id));
    printf("%s: id %d, roles [%s]\n", $email, $user->id, implode(', ', $roles));
}
