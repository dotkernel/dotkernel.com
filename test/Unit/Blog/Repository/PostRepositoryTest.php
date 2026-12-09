<?php

declare(strict_types=1);

namespace LightTest\Unit\Blog\Repository;

use Doctrine\ORM\EntityManager;
use Light\App\Helper\Paginator;
use Light\Blog\Entity\Author;
use Light\Blog\Entity\Category;
use Light\Blog\Entity\Post;
use Light\Blog\Enum\PostStatusEnum;
use Light\Blog\Repository\PostRepository;
use LightTest\Unit\Fixture\SqliteEntityManager as Db;
use LightTest\Unit\UnitTest;

use function array_map;
use function array_unique;
use function array_values;
use function assert;
use function iterator_to_array;

class PostRepositoryTest extends UnitTest
{
    private EntityManager $em;
    private Category $category;
    private Author $author;

    protected function setUp(): void
    {
        parent::setUp();

        $this->em       = Db::create();
        $this->category = Db::category($this->em, 'news');
        $this->author   = Db::author($this->em, 'jane');
    }

    /**
     * Posts p2 and p3 have the same date. Navigation must still visit every post once.
     */
    public function testGetAdjacentPostsVisitsPostsWithTheSameDate(): void
    {
        $p1 = Db::post($this->em, 'p1', $this->category, $this->author, '2026-01-01');
        $p2 = Db::post($this->em, 'p2', $this->category, $this->author, '2026-01-02');
        $p3 = Db::post($this->em, 'p3', $this->category, $this->author, '2026-01-02');
        $p4 = Db::post($this->em, 'p4', $this->category, $this->author, '2026-01-03');
        $this->em->flush();

        // Walk from the newest post to the oldest with the "previous" link.
        $visited = [];
        $current = $this->reload($p4);
        while ($current !== null) {
            $visited[] = $current->getSlug();
            $current   = $this->repository()->getAdjacentPosts($current)['previous'];
        }

        $this->assertCount(4, $visited);
        $this->assertSame('p4', $visited[0]);
        $this->assertSame('p1', $visited[3]);
        $this->assertEqualsCanonicalizing(['p2', 'p3'], [$visited[1], $visited[2]]);

        // The "next" link of each post must point back.
        foreach ([$p1, $p2, $p3] as $post) {
            $next = $this->repository()->getAdjacentPosts($this->reload($post))['next'];
            $this->assertNotNull($next);
            $this->assertSame($post->getSlug(), $this->repository()->getAdjacentPosts($next)['previous']?->getSlug());
        }
    }

    public function testGetAdjacentPostsSkipsPostsThatAreNotPublished(): void
    {
        Db::post($this->em, 'old', $this->category, $this->author, '2026-01-01');
        Db::post($this->em, 'draft', $this->category, $this->author, '2026-01-02', PostStatusEnum::Draft);
        $current = Db::post($this->em, 'new', $this->category, $this->author, '2026-01-03');
        $this->em->flush();

        $adjacent = $this->repository()->getAdjacentPosts($this->reload($current));

        $this->assertSame('old', $adjacent['previous']?->getSlug());
        $this->assertNull($adjacent['next']);
    }

    public function testGetArticlesListsOnlyPublishedPostsNewestFirst(): void
    {
        Db::post($this->em, 'old', $this->category, $this->author, '2026-01-01');
        Db::post($this->em, 'draft', $this->category, $this->author, '2026-01-02', PostStatusEnum::Draft);
        Db::post($this->em, 'archived', $this->category, $this->author, '2026-01-03', PostStatusEnum::Archived);
        Db::post($this->em, 'new', $this->category, $this->author, '2026-01-04');
        $this->em->flush();
        $this->em->clear();

        $paginator = $this->repository()->getArticles(Paginator::getParams([], 'articles.id'));

        $this->assertSame(2, $paginator->count());
        $this->assertSame(['new', 'old'], $this->slugs(iterator_to_array($paginator)));
    }

    /**
     * The list templates read the category and the author of each post. They must be
     * loaded with the posts, not with one query for each post.
     */
    public function testGetArticlesLoadsTheCategoryAndTheAuthorWithThePosts(): void
    {
        Db::post($this->em, 'a-post', $this->category, $this->author, '2026-01-01');
        $this->em->flush();
        $this->em->clear();

        $posts = iterator_to_array($this->repository()->getArticles(Paginator::getParams([], 'articles.id')));

        $this->assertCount(1, $posts);
        $post = $posts[0];
        assert($post instanceof Post);
        $this->assertFalse($this->em->isUninitializedObject($post->getCategory()));
        $this->assertFalse($this->em->isUninitializedObject($post->getAuthor()));
    }

    public function testGetArticlesPagesThroughPostsWithTheSameDateWithoutRepeats(): void
    {
        for ($i = 0; $i < 25; $i++) {
            Db::post($this->em, 'p' . $i, $this->category, $this->author, '2026-01-01');
        }
        $this->em->flush();
        $this->em->clear();

        $slugs = [];
        foreach ([1, 2, 3] as $page) {
            $params = Paginator::getParams(['page' => $page], 'articles.id');
            $slugs  = [...$slugs, ...$this->slugs(iterator_to_array($this->repository()->getArticles($params)))];
        }

        $this->assertCount(25, $slugs);
        $this->assertSame($slugs, array_values(array_unique($slugs)));
    }

    public function testGetArticleResourceMatchesTheCategory(): void
    {
        $other = Db::category($this->em, 'other');
        Db::post($this->em, 'a-post', $this->category, $this->author, '2026-01-01');
        $this->em->flush();
        $this->em->clear();

        $this->assertSame('a-post', $this->repository()->getArticleResource('a-post', 'news')?->getSlug());
        $this->assertSame('a-post', $this->repository()->getArticleResource('a-post')?->getSlug());
        $this->assertNull($this->repository()->getArticleResource('a-post', $other->getSlug()));
        $this->assertNull($this->repository()->getArticleResource('missing', 'news'));
    }

    public function testGetArticleByAuthorListsOnlyThePublishedPostsOfThatAuthor(): void
    {
        $other = Db::author($this->em, 'john');
        Db::post($this->em, 'mine', $this->category, $this->author, '2026-01-01');
        Db::post($this->em, 'my-draft', $this->category, $this->author, '2026-01-02', PostStatusEnum::Draft);
        Db::post($this->em, 'theirs', $this->category, $other, '2026-01-03');
        $this->em->flush();

        $paginator = $this->repository()->getArticleByAuthor(
            $this->author,
            Paginator::getParams([], 'posts.postDate')
        );

        $this->assertSame(['mine'], $this->slugs(iterator_to_array($paginator)));
    }

    public function testGetRecentPostsReturnsTheNewestPublishedPosts(): void
    {
        Db::post($this->em, 'p1', $this->category, $this->author, '2026-01-01');
        Db::post($this->em, 'p2', $this->category, $this->author, '2026-01-02');
        Db::post($this->em, 'draft', $this->category, $this->author, '2026-01-04', PostStatusEnum::Draft);
        Db::post($this->em, 'p3', $this->category, $this->author, '2026-01-03');
        $this->em->flush();

        $this->assertSame(['p3', 'p2'], $this->slugs($this->repository()->getRecentPosts(2)));
    }

    private function repository(): PostRepository
    {
        $repository = $this->em->getRepository(Post::class);
        assert($repository instanceof PostRepository);

        return $repository;
    }

    private function reload(Post $post): Post
    {
        $reloaded = $this->em->find(Post::class, $post->getId());
        assert($reloaded instanceof Post);

        return $reloaded;
    }

    /**
     * @param array<array-key, mixed> $posts
     * @return list<string>
     */
    private function slugs(array $posts): array
    {
        return array_values(array_map(static function (mixed $post): string {
            assert($post instanceof Post);

            return $post->getSlug();
        }, $posts));
    }
}
