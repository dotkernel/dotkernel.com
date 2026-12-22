<?php

declare(strict_types=1);

namespace LightTest\Unit\Blog\Entity;

use DateTimeImmutable;
use Light\Blog\Entity\Author;
use Light\Blog\Entity\Category;
use Light\Blog\Entity\Post;
use Light\Blog\Enum\PostStatusEnum;
use LightTest\Unit\UnitTest;

use function array_keys;

class CategoryTest extends UnitTest
{
    public function testGetPublishedPostsCountOnlyCountsPublishedPosts(): void
    {
        $category = new Category();

        $published = new Post();
        $published->setStatus(PostStatusEnum::Published);

        $draft = new Post();
        $draft->setStatus(PostStatusEnum::Draft);

        $private = new Post();
        $private->setStatus(PostStatusEnum::Private);

        $category->getPosts()->add($published);
        $category->getPosts()->add($draft);
        $category->getPosts()->add($private);

        self::assertSame(1, $category->getPublishedPostsCount());
    }

    /**
     * A category copy listed each post, and each post copy listed its category again.
     */
    public function testGetArrayCopyDoesNotRecurseIntoThePosts(): void
    {
        $category = new Category();
        $category->setName('News');
        $category->setSlug('news');
        $category->setVisibility(true);

        $post = new Post();
        $post->setCategory($category);
        $category->getPosts()->add($post);

        $copy = $category->getArrayCopy();

        $this->assertSame(['id', 'name', 'isVisible', 'slug'], array_keys($copy));
        $this->assertSame('news', $copy['slug']);
    }

    public function testThePostCopyHasTheDocumentedCategoryKeys(): void
    {
        $category = new Category();
        $category->setName('News');
        $category->setSlug('news');
        $category->setVisibility(true);

        $author = new Author();
        $author->setName('Jane');
        $author->setSlug('jane');

        $post = new Post();
        $post->setTitle('A post');
        $post->setSlug('a-post');
        $post->setExcerpt('An excerpt.');
        $post->setPostDate(new DateTimeImmutable('2026-01-01'));
        $post->setCategory($category);
        $post->setAuthor($author);
        $category->getPosts()->add($post);

        $this->assertSame(
            ['id' => $category->getId()->toString(), 'name' => 'News', 'slug' => 'news'],
            $post->getArrayCopy()['category']
        );
    }
}
