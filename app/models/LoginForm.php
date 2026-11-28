<?php

declare(strict_types=1);

namespace app\models;

use Yii;
use yii\base\Model;

/**
 * Login form shared by the public site and the admin module.
 *
 * Accepts a username OR an email address. The identity created here is an
 * `app\models\User` (FR-4.5): the same session logic serves both realms —
 * only the session NAME differs (see app/modules/admin/Module.php).
 */
class LoginForm extends Model
{
    public string $username = '';
    public string $password = '';
    public bool $rememberMe = true;

    private false|null|User $_user = false;

    public function rules(): array
    {
        return [
            [['username', 'password'], 'required'],
            ['rememberMe', 'boolean'],
            ['password', 'validatePassword'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'username' => 'Username or email',
            'password' => 'Password',
            'rememberMe' => 'Remember me',
        ];
    }

    public function validatePassword(string $attribute): void
    {
        if ($this->hasErrors()) {
            return;
        }
        $user = $this->getUser();
        if ($user === null || !$user->validatePassword($this->password)) {
            $this->addError($attribute, 'Incorrect username or password.');
        }
    }

    /**
     * Logs the user in using the current (already realm-scoped) session.
     */
    public function login(): bool
    {
        if (!$this->validate()) {
            return false;
        }

        return Yii::$app->user->login(
            $this->getUser(),
            $this->rememberMe ? 3600 * 24 * 30 : 0
        );
    }

    public function getUser(): false|null|User
    {
        if ($this->_user === false) {
            $this->_user = User::findByUsername($this->username)
                ?? User::findByEmail($this->username);
        }

        return $this->_user;
    }
}
