<?php

declare(strict_types=1);

namespace LightTest\Unit\Blog\Repository;

use Doctrine\ORM\EntityManager;
use Light\App\Helper\Paginator;
use Light\Blog\Entity\Author;
use Light\Blog\Entity\Category;
use Light\Blog\Entity\Post;
use Light\Blog\Entity\Tag;
use Light\Blog\Enum\PostStatusEnum;
use Light\Blog\Repository\AuthorRepository;
use Light\Blog\Repository\CategoryRepository;
use Light\Blog\Repository\TagRepository;
use LightTest\Unit\Fixture\SqliteEntityManager as Db;
use LightTest\Unit\UnitTest;

use function array_map;
use function array_values;
use function assert;
use function iterator_to_array;

/**
 * Runs the category, tag and author queries against a real (in-memory) database.
 */
class TaxonomyRepositoryTest extends UnitTest
{
    private EntityManager $em;
    private Category $news;
    private Author $jane;

    protected function setUp(): void
    {
        parent::setUp();

        $this->em   = Db::create();
        $this->news = Db::category($this->em, 'news');
        $this->jane = Db::author($this->em, 'jane');
    }

    public function testGetCategoryResourceFindsTheCategoryBySlug(): void
    {
        $this->em->flush();

        $this->assertSame('news', $this->categories()->getCategoryResource('news')?->getSlug());
        $this->assertNull($this->categories()->getCategoryResource('missing'));
    }

    public function testGetCategoryPostListsOnlyThePublishedPostsOfThatCategory(): void
    {
        $other = Db::category($this->em, 'other');
        Db::post($this->em, 'old', $this->news, $this->jane, '2026-01-01');
        Db::post($this->em, 'draft', $this->news, $this->jane, '2026-01-02', PostStatusEnum::Draft);
        Db::post($this->em, 'new', $this->news, $this->jane, '2026-01-03');
        Db::post($this->em, 'elsewhere', $other, $this->jane, '2026-01-04');
        $this->em->flush();

        $paginator = $this->categories()->getCategoryPost($this->news, Paginator::getParams([], 'articles.id'));

        $this->assertSame(2, $paginator->count());
        $this->assertSame(['new', 'old'], $this->slugs(iterator_to_array($paginator)));
    }

    public function testGetTagResourceFindsTheTagBySlug(): void
    {
        Db::tag($this->em, 'php');
        $this->em->flush();

        $this->assertSame('php', $this->tags()->getTagResource('php')?->getSlug());
        $this->assertNull($this->tags()->getTagResource('missing'));
    }

    public function testGetTagPostListsOnlyThePublishedPostsWithThatTag(): void
    {
        $php    = Db::tag($this->em, 'php');
        $other  = Db::tag($this->em, 'other');
        $tagged = Db::post($this->em, 'tagged', $this->news, $this->jane, '2026-01-01');
        $draft  = Db::post($this->em, 'draft', $this->news, $this->jane, '2026-01-02', PostStatusEnum::Draft);
        $wrong  = Db::post($this->em, 'wrong-tag', $this->news, $this->jane, '2026-01-03');
        Db::post($this->em, 'untagged', $this->news, $this->jane, '2026-01-04');
        Db::postTag($this->em, $tagged, $php);
        Db::postTag($this->em, $draft, $php);
        Db::postTag($this->em, $wrong, $other);
        $this->em->flush();

        $paginator = $this->tags()->getTagPost($php, Paginator::getParams([], 'articles.id'));

        $this->assertSame(['tagged'], $this->slugs(iterator_to_array($paginator)));
    }

    public function testGetAuthorResourceFindsTheAuthorBySlug(): void
    {
        $this->em->flush();

        $this->assertSame('jane', $this->authors()->getAuthorResource('jane')?->getSlug());
        $this->assertNull($this->authors()->getAuthorResource('missing'));
    }

    public function testGetAuthorsWithPublishedPostsSkipsAuthorsWithOnlyDrafts(): void
    {
        $john = Db::author($this->em, 'john');
        Db::post($this->em, 'published', $this->news, $this->jane, '2026-01-01');
        Db::post($this->em, 'draft', $this->news, $john, '2026-01-02', PostStatusEnum::Draft);
        $this->em->flush();

        $slugs = array_map(
            static fn (Author $author): string => $author->getSlug(),
            $this->authors()->getAuthorsWithPublishedPosts()
        );

        $this->assertSame(['jane'], array_values($slugs));
    }

    private function categories(): CategoryRepository
    {
        $repository = $this->em->getRepository(Category::class);
        assert($repository instanceof CategoryRepository);

        return $repository;
    }

    private function tags(): TagRepository
    {
        $repository = $this->em->getRepository(Tag::class);
        assert($repository instanceof TagRepository);

        return $repository;
    }

    private function authors(): AuthorRepository
    {
        $repository = $this->em->getRepository(Author::class);
        assert($repository instanceof AuthorRepository);

        return $repository;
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
