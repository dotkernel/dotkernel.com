<?php

declare(strict_types=1);

namespace LightTest\Unit\Blog\Handler;

use Laminas\Diactoros\Response\HtmlResponse;
use Laminas\Diactoros\ServerRequest;
use Light\Blog\Entity\Author;
use Light\Blog\Entity\Category;
use Light\Blog\Handler\GetAuthorCollectionHandler;
use Light\Blog\Repository\AuthorRepository;
use Light\Blog\Repository\CategoryRepository;
use LightTest\Unit\UnitTest;
use Mezzio\Template\TemplateRendererInterface;
use PHPUnit\Framework\MockObject\Exception;

class GetAuthorCollectionHandlerTest extends UnitTest
{
    /**
     * @throws Exception
     */
    public function testHandleRendersTheAuthorsTemplate(): void
    {
        $authors    = [$this->createStub(Author::class)];
        $categories = [$this->createStub(Category::class)];

        $template = $this->createMock(TemplateRendererInterface::class);
        $template->expects($this->once())
            ->method('render')
            ->with('page::authors', [
                'authors'    => $authors,
                'categories' => $categories,
            ])
            ->willReturn('<html lang="en"></html>');

        $response = $this->createHandler($template, $authors, $categories)->handle(new ServerRequest());

        $this->assertInstanceOf(HtmlResponse::class, $response);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('<html lang="en"></html>', (string) $response->getBody());
    }

    /**
     * Only authors that have published posts belong on the listing.
     *
     * @throws Exception
     */
    public function testHandleAsksTheRepositoryOnlyForAuthorsWithPublishedPosts(): void
    {
        $authorRepository = $this->createMock(AuthorRepository::class);
        $authorRepository->expects($this->once())
            ->method('getAuthorsWithPublishedPosts')
            ->willReturn([]);

        $categoryRepository = $this->createStub(CategoryRepository::class);
        $categoryRepository->method('getCategories')->willReturn([]);

        $template = $this->createStub(TemplateRendererInterface::class);
        $template->method('render')->willReturn('');

        (new GetAuthorCollectionHandler($template, $authorRepository, $categoryRepository))
            ->handle(new ServerRequest());
    }

    /**
     * @param Author[]   $authors
     * @param Category[] $categories
     * @throws Exception
     */
    private function createHandler(
        TemplateRendererInterface $template,
        array $authors,
        array $categories,
    ): GetAuthorCollectionHandler {
        $authorRepository = $this->createStub(AuthorRepository::class);
        $authorRepository->method('getAuthorsWithPublishedPosts')->willReturn($authors);

        $categoryRepository = $this->createStub(CategoryRepository::class);
        $categoryRepository->method('getCategories')->willReturn($categories);

        return new GetAuthorCollectionHandler($template, $authorRepository, $categoryRepository);
    }
}
