<?php

declare(strict_types=1);

namespace Light\Blog\Repository;

use Doctrine\ORM\Tools\Pagination\Paginator as DoctrinePaginator;
use Light\App\DBAL\Types\UuidType;
use Light\App\Repository\AbstractRepository;
use Light\Blog\Entity\Author;
use Light\Blog\Entity\Post;
use Light\Blog\Enum\PostStatusEnum;

class PostRepository extends AbstractRepository
{
    /**
     * @param array<string, mixed> $params
     * @return DoctrinePaginator<Post>
     */
    public function getArticles(array $params): DoctrinePaginator
    {
        $qb = $this->getQueryBuilder()
            ->select('articles', 'category', 'author')
            ->from(Post::class, 'articles')
            ->innerJoin('articles.category', 'category')
            ->innerJoin('articles.author', 'author')
            ->where('articles.status = :published')
            ->setParameter('published', PostStatusEnum::Published)
            ->orderBy('articles.postDate', $params['dir'])
            ->addOrderBy('articles.id', $params['dir'])
            ->setFirstResult($params['offset'])
            ->setMaxResults($params['limit']);

        return new DoctrinePaginator($qb->getQuery());
    }

    public function getArticleResource(string $slug, ?string $categorySlug = null): ?Post
    {
        $qb = $this->getQueryBuilder()
            ->select('articles')
            ->from(Post::class, 'articles')
            ->where('articles.slug = :slug')
            ->setParameter('slug', $slug);

        if ($categorySlug !== null) {
            $qb->leftJoin('articles.category', 'category')
                ->andWhere('category.slug = :categorySlug')
                ->setParameter('categorySlug', $categorySlug);
        }

        return $qb->getQuery()->getOneOrNullResult();
    }

    /**
     * @param array<string, mixed> $params
     * @return DoctrinePaginator<Post>
     */
    public function getArticleByAuthor(Author $author, array $params): DoctrinePaginator
    {
        $qb = $this->getQueryBuilder()
            ->select('posts', 'category', 'author')
            ->from(Post::class, 'posts')
            ->innerJoin('posts.category', 'category')
            ->innerJoin('posts.author', 'author')
            ->where('posts.author = :author')
            ->andWhere('posts.status = :published')
            ->setParameter('author', $author)
            ->setParameter('published', PostStatusEnum::Published)
            ->orderBy('posts.postDate', $params['dir'])
            ->addOrderBy('posts.id', $params['dir'])
            ->setFirstResult($params['offset'])
            ->setMaxResults($params['limit']);

        return new DoctrinePaginator($qb->getQuery());
    }

    /**
     * @return array{previous: Post|null, next: Post|null}
     */
    public function getAdjacentPosts(Post $post): array
    {
        $previous = $this->getQueryBuilder()
            ->select('articles')
            ->from(Post::class, 'articles')
            ->where('articles.status = :published')
            ->andWhere('articles.postDate < :postDate OR (articles.postDate = :postDate AND articles.id < :id)')
            ->setParameter('published', PostStatusEnum::Published)
            ->setParameter('postDate', $post->getPostDate())
            ->setParameter('id', $post->getId(), UuidType::NAME)
            ->orderBy('articles.postDate', 'DESC')
            ->addOrderBy('articles.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        $next = $this->getQueryBuilder()
            ->select('articles')
            ->from(Post::class, 'articles')
            ->where('articles.status = :published')
            ->andWhere('articles.postDate > :postDate OR (articles.postDate = :postDate AND articles.id > :id)')
            ->setParameter('published', PostStatusEnum::Published)
            ->setParameter('postDate', $post->getPostDate())
            ->setParameter('id', $post->getId(), UuidType::NAME)
            ->orderBy('articles.postDate', 'ASC')
            ->addOrderBy('articles.id', 'ASC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return ['previous' => $previous, 'next' => $next];
    }

    /**
     * @return array<int, Post>
     */
    public function getPublishedPosts(): array
    {
        return $this->getQueryBuilder()
            ->select('articles')
            ->from(Post::class, 'articles')
            ->where('articles.status = :published')
            ->setParameter('published', PostStatusEnum::Published)
            ->orderBy('articles.postDate', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return array<int, Post>
     */
    public function getRecentPosts(int $limit = 5): array
    {
        $qb = $this->getQueryBuilder()
            ->select('articles')
            ->from(Post::class, 'articles')
            ->where('articles.status = :published')
            ->setParameter('published', PostStatusEnum::Published)
            ->orderBy('articles.postDate', 'DESC')
            ->setMaxResults($limit);

        return $qb->getQuery()->getResult();
    }
}
