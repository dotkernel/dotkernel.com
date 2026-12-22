<?php

declare(strict_types=1);

namespace LightTest\Unit\App\Handler;

use ArrayIterator;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Laminas\Diactoros\Response\HtmlResponse;
use Laminas\Diactoros\ServerRequest;
use Light\App\Handler\GetSecurityViewHandler;
use Light\Blog\Entity\Category;
use Light\Blog\Entity\Post;
use Light\Blog\Repository\CategoryRepository;
use Light\Blog\Repository\PostRepository;
use LightTest\Unit\UnitTest;
use Mezzio\Template\TemplateRendererInterface;
use PHPUnit\Framework\MockObject\Exception;

use function array_keys;

class GetSecurityViewHandlerTest extends UnitTest
{
    /**
     * @throws Exception
     */
    public function testHandleListsThePublishedArticlesOfTheSecurityCategory(): void
    {
        $articles = [$this->createStub(Post::class), $this->createStub(Post::class)];

        $parameters = $this->render($this->createStub(Category::class), $articles);

        $this->assertSame($articles, $parameters['articles']);
    }

    /**
     * The page must still render before the category row is seeded.
     *
     * @throws Exception
     */
    public function testHandleRendersAnEmptyListWhenTheCategoryIsMissing(): void
    {
        $parameters = $this->render(null, []);

        $this->assertNull($parameters['category']);
        $this->assertSame([], $parameters['articles']);
    }

    /**
     * @throws Exception
     */
    public function testHandleAlsoSuppliesThePostsAndCategoriesTheLayoutNeeds(): void
    {
        $parameters = $this->render(null, []);

        $this->assertSame(
            ['posts', 'categories', 'category', 'articles', 'articleLimit'],
            array_keys($parameters)
        );
        $this->assertSame(GetSecurityViewHandler::ARTICLE_LIMIT, $parameters['articleLimit']);
        $this->assertCount(1, $parameters['posts']);
        $this->assertCount(1, $parameters['categories']);
    }

    /**
     * The template shows "See more" only when the list comes back full, so the query must ask
     * the repository for exactly the limit, newest first.
     *
     * @throws Exception
     */
    public function testHandleAsksTheRepositoryForOnePageOfArticlesNewestFirst(): void
    {
        $category = $this->createStub(Category::class);

        $paginator = $this->createStub(Paginator::class);
        $paginator->method('getIterator')->willReturn(new ArrayIterator([]));

        $categoryRepository = $this->createMock(CategoryRepository::class);
        $categoryRepository->method('getCategories')->willReturn([]);
        $categoryRepository->method('getCategoryResource')->willReturn($category);
        $categoryRepository
            ->expects($this->once())
            ->method('getCategoryPost')
            ->with($category, [
                'dir'    => 'desc',
                'offset' => 0,
                'limit'  => GetSecurityViewHandler::ARTICLE_LIMIT,
            ])
            ->willReturn($paginator);

        $postRepository = $this->createStub(PostRepository::class);
        $postRepository->method('getRecentPosts')->willReturn([]);

        $template = $this->createStub(TemplateRendererInterface::class);
        $template->method('render')->willReturn('<html lang="en"></html>');

        $handler = new GetSecurityViewHandler($template, $categoryRepository, $postRepository);

        $handler->handle(new ServerRequest());
    }

    /**
     * @throws Exception
     */
    public function testHandleLooksTheCategoryUpByItsSlug(): void
    {
        $template = $this->createStub(TemplateRendererInterface::class);
        $template->method('render')->willReturn('<html lang="en"></html>');

        $categoryRepository = $this->createMock(CategoryRepository::class);
        $categoryRepository
            ->expects($this->once())
            ->method('getCategoryResource')
            ->with(GetSecurityViewHandler::CATEGORY_SLUG)
            ->willReturn(null);
        $categoryRepository->method('getCategories')->willReturn([]);

        $postRepository = $this->createStub(PostRepository::class);
        $postRepository->method('getRecentPosts')->willReturn([]);

        $handler = new GetSecurityViewHandler($template, $categoryRepository, $postRepository);

        $handler->handle(new ServerRequest());
    }

    /**
     * @throws Exception
     */
    public function testHandleReturnsAnHtmlResponse(): void
    {
        $template = $this->createStub(TemplateRendererInterface::class);
        $template->method('render')->willReturn('<html lang="en"></html>');

        $response = $this->createHandler($template, null, [])->handle(new ServerRequest());

        $this->assertInstanceOf(HtmlResponse::class, $response);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('<html lang="en"></html>', (string) $response->getBody());
    }

    /**
     * Renders the page and returns the parameters the handler passed to the template.
     *
     * @param array<int, Post> $articles
     * @return array<string, mixed>
     * @throws Exception
     */
    private function render(?Category $category, array $articles): array
    {
        $captured = [];
        $template = $this->createMock(TemplateRendererInterface::class);

        $template
            ->expects($this->once())
            ->method('render')
            ->willReturnCallback(
                function (string $name, mixed $parameters = []) use (&$captured): string {
                    $this->assertSame(GetSecurityViewHandler::TEMPLATE, $name);
                    $this->assertIsArray($parameters);
                    $captured = $parameters;

                    return '<html lang="en"></html>';
                }
            );

        $this->createHandler($template, $category, $articles)->handle(new ServerRequest());

        return $captured;
    }

    /**
     * @param array<int, Post> $articles
     * @throws Exception
     */
    private function createHandler(
        TemplateRendererInterface $template,
        ?Category $category,
        array $articles,
    ): GetSecurityViewHandler {
        $paginator = $this->createStub(Paginator::class);
        $paginator->method('getIterator')->willReturn(new ArrayIterator($articles));

        $postRepository = $this->createStub(PostRepository::class);
        $postRepository->method('getRecentPosts')->willReturn([$this->createStub(Post::class)]);

        $categoryRepository = $this->createStub(CategoryRepository::class);
        $categoryRepository->method('getCategories')->willReturn([$this->createStub(Category::class)]);
        $categoryRepository->method('getCategoryResource')->willReturn($category);
        $categoryRepository->method('getCategoryPost')->willReturn($paginator);

        return new GetSecurityViewHandler($template, $categoryRepository, $postRepository);
    }
}
