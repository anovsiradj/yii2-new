<?php

declare(strict_types=1);

namespace app\models;

/**
 * Post ActiveRecord — a minimal example model used by app\services\PostService
 * (FR-5.2) to demonstrate the service-layer patterns.
 *
 * NOTE: the `post` table is not created by the shipped init migration; it is a
 * demo surface. Create it (or swap in your own model) when adapting the service.
 */
class Post extends \yii\db\ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%post}}';
    }

    public function rules(): array
    {
        return [
            [['title', 'body'], 'required'],
            [['title'], 'string', 'max' => 255],
            [['body'], 'string'],
            [['status'], 'default', 'value' => 1],
            [['status'], 'integer'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'title' => 'Title',
            'body' => 'Body',
            'status' => 'Status',
            'created_at' => 'Created At',
        ];
    }
}
