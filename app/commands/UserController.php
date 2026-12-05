<?php

declare(strict_types=1);

namespace app\commands;

use app\models\User;
use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\helpers\Console;

/**
 * User management (FR-11/FR-10.2).
 *
 * ./yii user/create-admin <email> <password>
 */
class UserController extends Controller
{
    /**
     * Creates an admin user and assigns the RBAC role `admin`.
     *
     * The username is derived from the email local-part; when taken, the full
     * email address is used instead so the command stays non-interactive.
     */
    public function actionCreateAdmin(string $email, string $password): int
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Console::error("\"{$email}\" is not a valid email address.");

            return ExitCode::DATAERR;
        }

        // Ensure the RBAC baseline exists before assigning the role.
        RbacController::seed();

        $user = new User();
        $username = strstr($email, '@', true) ?: $email;
        if (User::findByUsername($username) !== null) {
            $username = $email;
        }

        $user->username = $username;
        $user->email = $email;
        $user->generateAuthKey();
        $user->setPassword($password);

        if (!$user->save()) {
            foreach ($user->getFirstErrors() as $error) {
                Console::error($error);
            }

            return ExitCode::DATAERR;
        }

        $role = Yii::$app->authManager->getRole('admin');
        if ($role === null) {
            Console::error('Role `admin` not found — run `php yii rbac/init` first.');

            return ExitCode::UNSPECIFIED_ERROR;
        }
        Yii::$app->authManager->assign($role, (string) $user->id);

        Console::output("Admin user created: #{$user->id} {$user->email} (username: {$user->username})");

        return ExitCode::OK;
    }
}
