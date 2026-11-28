<?php

declare(strict_types=1);

namespace app\models;

use yii\behaviors\TimestampBehavior;

/**
 * User ActiveRecord — the single identity model for the whole application (FR-4.5).
 *
 * Both the public site and the admin module authenticate against this model.
 * Users holding the RBAC role `admin` gain access to the admin module.
 */
class User extends \yii\db\ActiveRecord implements \yii\web\IdentityInterface
{
    public static function tableName(): string
    {
        return '{{%user}}';
    }

    public function behaviors(): array
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'createdAtAttribute' => 'created_at',
                'updatedAtAttribute' => false,
            ],
        ];
    }

    public function rules(): array
    {
        return [
            [['username', 'email', 'password_hash', 'auth_key'], 'required'],
            [['username', 'email'], 'string', 'max' => 190],
            [['username', 'email'], 'unique'],
            ['email', 'email'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'username' => 'Username',
            'email' => 'Email',
            'password_hash' => 'Password Hash',
            'created_at' => 'Created At',
        ];
    }

    // -- IdentityInterface ----------------------------------------------------

    public static function findIdentity($id): ?self
    {
        return static::findOne(['id' => $id]);
    }

    public static function findIdentityByAccessToken($token, $type = null): ?self
    {
        return null; // token auth is an application concern; not part of the template.
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAuthKey(): ?string
    {
        return $this->auth_key;
    }

    public function validateAuthKey($authKey): bool
    {
        return $this->auth_key === $authKey;
    }

    // -- finders ----------------------------------------------------------------

    public static function findByUsername(string $username): ?self
    {
        return static::findOne(['username' => $username]);
    }

    public static function findByEmail(string $email): ?self
    {
        return static::findOne(['email' => $email]);
    }

    // -- password handling --------------------------------------------------------

    public function setPassword(string $password): void
    {
        $this->password_hash = \Yii::$app->security->generatePasswordHash($password);
    }

    public function validatePassword(string $password): bool
    {
        return \Yii::$app->security->validatePassword($password, $this->password_hash);
    }

    public function generateAuthKey(): void
    {
        $this->auth_key = \Yii::$app->security->generateRandomString();
    }
}
