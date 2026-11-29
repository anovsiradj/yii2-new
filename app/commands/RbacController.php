<?php

declare(strict_types=1);

namespace app\commands;

use Yii;
use yii\console\Controller;

/**
 * RBAC seeding (FR-10.1/FR-10.2).
 *
 * ./yii rbac/init seeds:
 *   - permission `site/*`  — every public-site route
 *   - permission `admin/*` — every admin-module route
 *   - role `admin`         — admin/* + site/*
 *   - role `user`          — site/*
 *   - default assignment   — user id 1 -> role `admin` (when user 1 exists)
 *
 * Route-permission mapping convention (FR-10.4):
 *   admin/post/index -> permission `admin/post/index`
 *   admin/post/*     -> permission `admin/post/*`  (used by AccessControl)
 */
class RbacController extends Controller
{
    public function actionInit(): void
    {
        self::seed();
    }

    /**
     * Idempotent seeding. Static so other commands (e.g. user/create-admin)
     * can guarantee the baseline items exist before assigning roles.
     */
    public static function seed(): void
    {
        $auth = Yii::$app->authManager;

        // Permissions -----------------------------------------------------------
        $permSite = self::ensurePermission($auth, 'site/*', 'All public-site routes');
        $permAdmin = self::ensurePermission($auth, 'admin/*', 'All admin-module routes');

        // Roles -------------------------------------------------------------------
        $roleUser = self::ensureRole($auth, 'user', 'Authenticated public-site user');
        $roleAdmin = self::ensureRole($auth, 'admin', 'Administrator');

        // Hierarchy -----------------------------------------------------------------
        foreach ([[$roleAdmin, $permAdmin], [$roleAdmin, $permSite], [$roleUser, $permSite]] as [$parent, $child]) {
            if (!$auth->hasChild($parent, $child)) {
                $auth->addChild($parent, $child);
            }
        }

        // Default assignment: user id 1 -> admin (FR-10.2) -----------------------------
        $adminUser = \app\models\User::findOne(['id' => 1]);
        if ($adminUser !== null && !$auth->getAssignment('admin', (string) $adminUser->id)) {
            $auth->assign($roleAdmin, (string) $adminUser->id);
            self::stdoutLine("assigned role `admin` to user #{$adminUser->id} ({$adminUser->email})");
        }

        self::stdoutLine('RBAC baseline ready: roles `admin`, `user`; permissions `admin/*`, `site/*`.');
    }

    private static function ensurePermission(\yii\rbac\ManagerInterface $auth, string $name, string $description): \yii\rbac\Permission
    {
        $item = $auth->getPermission($name);
        if ($item === null) {
            $item = $auth->createPermission($name);
            $item->description = $description;
            $auth->add($item);
            self::stdoutLine("created permission `{$name}`");
        }

        /** @var \yii\rbac\Permission $item */
        return $item;
    }

    private static function ensureRole(\yii\rbac\ManagerInterface $auth, string $name, string $description): \yii\rbac\Role
    {
        $item = $auth->getRole($name);
        if ($item === null) {
            $item = $auth->createRole($name);
            $item->description = $description;
            $auth->add($item);
            self::stdoutLine("created role `{$name}`");
        }

        /** @var \yii\rbac\Role $item */
        return $item;
    }

    private static function stdoutLine(string $message): void
    {
        \yii\helpers\Console::stdout($message . PHP_EOL);
    }
}
