<?php

declare(strict_types=1);

namespace LightTest\Unit\Fixture;

use DateTimeImmutable;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Types\Type;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use Light\App\DBAL\Types\UuidType;
use Light\Blog\DBAL\Types\PostStatusEnumType;
use Light\Blog\Entity\Author;
use Light\Blog\Entity\Category;
use Light\Blog\Entity\Post;
use Light\Blog\Entity\PostTag;
use Light\Blog\Entity\Tag;
use Light\Blog\Enum\PostStatusEnum;

use function dirname;

/**
 * Builds an entity manager on an in-memory SQLite database from the entity attributes,
 * with the schema created. It writes no cache files, and each call gives an empty database.
 */
final class SqliteEntityManager
{
    public static function create(): EntityManager
    {
        $types = [UuidType::NAME => UuidType::class, PostStatusEnumType::NAME => PostStatusEnumType::class];
        foreach ($types as $name => $class) {
            if (! Type::hasType($name)) {
                Type::addType($name, $class);
            }
        }

        $root   = dirname(__DIR__, 3);
        $config = ORMSetup::createAttributeMetadataConfig(
            [$root . '/src/Blog/src/Entity', $root . '/src/App/src/Entity'],
            true,
        );
        $config->enableNativeLazyObjects(true);

        $connection    = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config);
        $entityManager = new EntityManager($connection, $config);
        (new SchemaTool($entityManager))->createSchema($entityManager->getMetadataFactory()->getAllMetadata());

        return $entityManager;
    }

    public static function author(EntityManager $entityManager, string $slug): Author
    {
        $author = new Author();
        $author->setName($slug);
        $author->setSlug($slug);
        $entityManager->persist($author);

        return $author;
    }

    public static function category(EntityManager $entityManager, string $slug): Category
    {
        $category = new Category();
        $category->setName($slug);
        $category->setSlug($slug);
        $category->setVisibility(true);
        $entityManager->persist($category);

        return $category;
    }

    public static function tag(EntityManager $entityManager, string $slug): Tag
    {
        $tag = new Tag();
        $tag->setName($slug);
        $tag->setSlug($slug);
        $entityManager->persist($tag);

        return $tag;
    }

    public static function post(
        EntityManager $entityManager,
        string $slug,
        Category $category,
        Author $author,
        string $postDate,
        PostStatusEnum $status = PostStatusEnum::Published,
    ): Post {
        $post = new Post();
        $post->setTitle($slug);
        $post->setSlug($slug);
        $post->setExcerpt('An excerpt.');
        $post->setCategory($category);
        $post->setAuthor($author);
        $post->setPostDate(new DateTimeImmutable($postDate));
        $post->setStatus($status);
        $entityManager->persist($post);

        return $post;
    }

    public static function postTag(EntityManager $entityManager, Post $post, Tag $tag): PostTag
    {
        $postTag = new PostTag();
        $postTag->setPost($post);
        $postTag->setTag($tag);
        $entityManager->persist($postTag);

        return $postTag;
    }
}
