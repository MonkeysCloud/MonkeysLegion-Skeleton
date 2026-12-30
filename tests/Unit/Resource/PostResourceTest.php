<?php

declare(strict_types=1);

namespace Tests\Unit\Resource;

use App\Entity\Post;
use App\Entity\User;
use App\Resource\PostResource;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(PostResource::class)]
final class PostResourceTest extends TestCase
{
    private function makePost(): Post
    {
        $author = new User();
        $author->email = 'author@test.com';
        $author->name = 'Author';
        $author->password_hash = 'hash';
        $ref = new \ReflectionProperty($author, 'id');
        $ref->setValue($author, 5);

        $post = new Post();
        $post->title = 'Test Post';
        $post->slug = 'test-post';
        $post->body = 'This is a test body for the post.';
        $post->status = 'draft';
        $post->author = $author;

        $ref = new \ReflectionProperty($post, 'id');
        $ref->setValue($post, 10);
        $ref = new \ReflectionProperty($post, 'created_at');
        $ref->setValue($post, new \DateTimeImmutable('2026-01-01T00:00:00+00:00'));
        $ref = new \ReflectionProperty($post, 'updated_at');
        $ref->setValue($post, new \DateTimeImmutable('2026-01-02T00:00:00+00:00'));

        return $post;
    }

    #[Test]
    public function toArrayReturnsCorrectStructure(): void
    {
        $post = $this->makePost();
        $data = PostResource::toArray($post);

        self::assertSame([
            'id' => 10,
            'type' => 'posts',
            'attributes' => [
                'title' => 'Test Post',
                'slug' => 'test-post',
                'excerpt' => 'This is a test body for the post.',
                'body' => 'This is a test body for the post.',
                'status' => 'draft',
                'is_published' => false,
                'published_at' => null,
                'created_at' => '2026-01-01T00:00:00+00:00',
                'updated_at' => '2026-01-02T00:00:00+00:00',
            ],
            'relationships' => ['author' => ['id' => 5, 'type' => 'users', 'name' => 'Author']],
        ], $data);
    }

    #[Test]
    public function toArrayWithPublishedPost(): void
    {
        $post = $this->makePost();
        $post->publish();
        $post->published_at = new \DateTimeImmutable('2026-01-03T00:00:00+00:00');
        $data = PostResource::toArray($post);

        $attributes = $data['attributes'] ?? null;
        self::assertIsArray($attributes);
        self::assertTrue($attributes['is_published'] ?? null);
        self::assertSame('2026-01-03T00:00:00+00:00', $attributes['published_at'] ?? null);
    }

    #[Test]
    public function makeReturnsJsonResponse(): void
    {
        $post = $this->makePost();
        $response = PostResource::make($post);

        self::assertSame(200, $response->getStatusCode());
        self::assertStringStartsWith('application/json', $response->getHeaderLine('Content-Type'));
        $body = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(['data' => PostResource::toArray($post)], $body);
    }

    #[Test]
    public function collectionReturnsCorrectFormat(): void
    {
        $first = $this->makePost();
        $second = $this->makePost();
        $second->title = 'Another Post';
        $response = PostResource::collection([$first, $second]);

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame([
            'data' => [PostResource::toArray($first), PostResource::toArray($second)],
            'meta' => ['total' => 2],
        ], $body);
    }
}
