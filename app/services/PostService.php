<?php

declare(strict_types=1);

namespace app\services;

use app\models\Post;
use Yii;
use yii\db\Query;

/**
 * Example service (FR-5.2) — demonstrates the four persistence styles used by
 * services in app/services/:
 *
 *   1. ActiveRecord read   -> latestPosts()
 *   2. ActiveRecord write  -> createPost()
 *   3. Query Builder       -> countByStatus()
 *   4. Raw SQL             -> searchTitlesRaw()
 *
 * A service is a plain PHP class: it extends no Yii2 class, it is registered in
 * config/web.php and is constructable via the DI container —
 * `Yii::$app->get('postService')` or `Yii::createObject(PostService::class)`.
 *
 * Deliberately absent (FR-5.3): repository interfaces, separate domain entities,
 * a Domain/ folder, event sourcing, CQRS.
 */
final class PostService
{
    /** ActiveRecord read (FR-5.2 #1). */
    public function latestPosts(int $limit = 10): array
    {
        return Post::find()
            ->orderBy(['id' => SORT_DESC])
            ->limit($limit)
            ->all();
    }

    /** ActiveRecord write (FR-5.2 #2). */
    public function createPost(string $title, string $body, int $status = 1): Post
    {
        $post = new Post();
        $post->title = $title;
        $post->body = $body;
        $post->status = $status;
        if (!$post->save()) {
            throw new \RuntimeException('Failed to save post: ' . reset($post->getFirstErrors()));
        }

        return $post;
    }

    /** Query Builder (FR-5.2 #3). */
    public function countByStatus(): array
    {
        return (new Query())
            ->select(['status', 'COUNT(*) AS total'])
            ->from('{{%post}}')
            ->groupBy(['status'])
            ->all();
    }

    /** Raw SQL (FR-5.2 #4). */
    public function searchTitlesRaw(string $term): array
    {
        $sql = 'SELECT [[id]], [[title]] FROM {{%post}} WHERE [[title]] LIKE :term';

        return Yii::$app->db->createCommand($sql, [':term' => '%' . $term . '%'])->queryAll();
    }
}
