<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use app\models\Post;
use app\services\PostService;
use Yii;
use Codeception\Test\Unit;

/**
 * Unit test for app\services\PostService (FR-12.3).
 *
 * Covers all four persistence styles the service demonstrates (FR-5.2):
 * ActiveRecord read, ActiveRecord write, Query Builder, raw SQL.
 */
final class PostServiceTest extends Unit
{
    private PostService $service;

    protected function _before(): void
    {
        $this->service = Yii::$app->get('postService');
    }

    public function testCreatePostPersistsViaActiveRecord(): void
    {
        $post = $this->service->createPost('Hello world', 'First post body');

        $this->assertNotNull($post->id);
        $this->assertSame('Hello world', $post->title);

        $found = Post::findOne(['id' => $post->id]);
        $this->assertNotNull($found);
        $this->assertSame('First post body', $found->body);
    }

    public function testLatestPostsReturnsNewestFirst(): void
    {
        $this->service->createPost('First', 'one');
        $this->service->createPost('Second', 'two');

        $posts = $this->service->latestPosts(10);

        $this->assertGreaterThanOrEqual(2, count($posts));
        $this->assertSame('Second', $posts[0]->title);
        $this->assertSame('First', $posts[1]->title);
    }

    public function testLatestPostsRespectsLimit(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->service->createPost("Post {$i}", 'body');
        }

        $this->assertCount(2, $this->service->latestPosts(2));
    }

    public function testCountByStatusUsesQueryBuilder(): void
    {
        $this->service->createPost('A', 'a', 1);
        $this->service->createPost('B', 'b', 1);
        $this->service->createPost('C', 'c', 2);

        $rows = $this->service->countByStatus();

        $byStatus = [];
        foreach ($rows as $row) {
            $byStatus[(int) $row['status']] = (int) $row['total'];
        }

        $this->assertSame(2, $byStatus[1]);
        $this->assertSame(1, $byStatus[2]);
    }

    public function testSearchTitlesRawUsesRawSql(): void
    {
        $this->service->createPost('Unique Widget Title', 'body');
        $this->service->createPost('Something Else', 'body');

        $rows = $this->service->searchTitlesRaw('Unique Widget');

        $this->assertCount(1, $rows);
        $this->assertSame('Unique Widget Title', $rows[0]['title']);
    }
}
