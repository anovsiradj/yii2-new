<?php

declare(strict_types=1);

namespace Tests\Support;

use yii\db\Connection;
use yii\rbac\DbManager;

/**
 * Creates and seeds the disposable SQLite test database (runtime/test.db).
 *
 * Runs the shipped init migration (src/migrations/m260101_000000_init.php) plus
 * a demo `post` table for app\services\PostService, then seeds:
 *   - user #1 admin@example.test / admin123  (assigned RBAC role `admin`)
 *   - user #2 user@example.test  / user123   (no role)
 *   - RBAC items: permissions site/* + admin/*, roles admin + user (FR-10.2).
 */
final class TestDatabase
{
    private static bool $prepared = false;

    public static function dsn(): string
    {
        return 'sqlite:' . self::file();
    }

    public static function file(): string
    {
        return dirname(__DIR__, 2) . '/runtime/test.db';
    }

    public static function prepare(): void
    {
        if (self::$prepared) {
            return;
        }
        self::$prepared = true;

        $file = self::file();
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0777, true);
        }
        if (is_file($file)) {
            unlink($file); // always start from a pristine database
        }

        // schemaCache => null: Schema::refresh() would otherwise resolve the
        // string 'cache' against Yii::$app, which does not exist yet at this
        // point (TestDatabase runs before the application is constructed).
        $db = new Connection(['dsn' => self::dsn(), 'schemaCache' => null]);

        // Schema: the same migration the application ships with (FR-7.3).
        // Migrations are path-loaded (FR-7.4), so the file is required explicitly.
        // compact => true keeps the migration silent: any output here would send
        // headers, and Module::bootstrap() must still be able to rename the session.
        require_once dirname(__DIR__, 2) . '/src/migrations/m260101_000000_init.php';
        $migration = new \m260101_000000_init(['db' => $db, 'compact' => true]);
        $migration->up();

        // Demo table for PostService (intentionally NOT in the shipped migration).
        $db->createCommand()->createTable('{{%post}}', [
            'id' => 'pk',
            'title' => 'string(255)',
            'body' => 'text',
            'status' => 'integer DEFAULT 1',
            'created_at' => 'integer',
        ])->execute();

        // Seed users ---------------------------------------------------------------
        $security = new \yii\base\Security();
        $now = time();
        $db->createCommand()->insert('{{%user}}', [
            'id' => 1,
            'username' => 'admin',
            'email' => 'admin@example.test',
            'password_hash' => $security->generatePasswordHash('admin123'),
            'auth_key' => $security->generateRandomString(),
            'created_at' => $now,
        ])->execute();
        $db->createCommand()->insert('{{%user}}', [
            'id' => 2,
            'username' => 'user',
            'email' => 'user@example.test',
            'password_hash' => $security->generatePasswordHash('user123'),
            'auth_key' => $security->generateRandomString(),
            'created_at' => $now,
        ])->execute();

        // Seed RBAC (mirrors app\commands\RbacController::seed()) --------------------
        $auth = new DbManager(['db' => $db]);

        $permSite = $auth->createPermission('site/*');
        $auth->add($permSite);
        $permAdmin = $auth->createPermission('admin/*');
        $auth->add($permAdmin);

        $roleUser = $auth->createRole('user');
        $auth->add($roleUser);
        $roleAdmin = $auth->createRole('admin');
        $auth->add($roleAdmin);

        $auth->addChild($roleAdmin, $permAdmin);
        $auth->addChild($roleAdmin, $permSite);
        $auth->addChild($roleUser, $permSite);

        $auth->assign($roleAdmin, '1'); // default assignment: user id 1 -> admin (FR-10.2)
    }
}
