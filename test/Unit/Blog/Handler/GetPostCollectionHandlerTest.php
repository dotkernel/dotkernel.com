<?php

declare(strict_types=1);

namespace LightTest\Unit\Blog\Handler;

use Doctrine\ORM\Query;
use Doctrine\ORM\Tools\Pagination\Paginator as DoctrinePaginator;
use Laminas\Diactoros\Response\HtmlResponse;
use Laminas\Diactoros\ServerRequest;
use Light\Blog\Handler\GetPostCollectionHandler;
use Light\Blog\Repository\CategoryRepository;
use Light\Blog\Repository\PostRepository;
use LightTest\Unit\UnitTest;
use Mezzio\Template\TemplateRendererInterface;
use PHPUnit\Framework\MockObject\Exception;

class GetPostCollectionHandlerTest extends UnitTest
{
    /**
     * @throws Exception
     */
    public function testHandleRendersTheBlogTemplate(): void
    {
        $template = $this->createMock(TemplateRendererInterface::class);
        $template->expects($this->once())
            ->method('render')
            ->with('page::blog', $this->anything())
            ->willReturn('<html lang="en"></html>');

        $response = $this->createHandler($template)->handle(new ServerRequest());

        $this->assertInstanceOf(HtmlResponse::class, $response);
        $this->assertSame(200, $response->getStatusCode());
    }

    /**
     * The listing sorts by articles.id descending unless the query string says otherwise.
     *
     * @throws Exception
     */
    public function testHandleUsesTheDefaultSortWhenTheQueryStringIsEmpty(): void
    {
        $params = $this->capturedTemplateParams(new ServerRequest());

        $this->assertSame('articles.id', $params['sort']);
        $this->assertSame('desc', $params['dir']);
        $this->assertSame(0, $params['offset']);
        $this->assertSame(10, $params['limit']);
    }

    /**
     * @throws Exception
     */
    public function testHandleTurnsThePageQueryParameterIntoAnOffset(): void
    {
        $request = (new ServerRequest())->withQueryParams(['page' => '3']);

        $params = $this->capturedTemplateParams($request);

        $this->assertSame(3, $params['page']);
        $this->assertSame(20, $params['offset']);
    }

    /**
     * @throws Exception
     */
    public function testHandlePassesTheRepositoryParamsToTheArticleQuery(): void
    {
        $postRepository = $this->createMock(PostRepository::class);
        $postRepository->expects($this->once())
            ->method('getArticles')
            ->with($this->callback(
                static fn (array $params): bool => $params['limit'] === 25 && $params['dir'] === 'asc'
            ))
            ->willReturn($this->createPaginator());

        $categoryRepository = $this->createStub(CategoryRepository::class);
        $categoryRepository->method('getCategories')->willReturn([]);

        $template = $this->createStub(TemplateRendererInterface::class);
        $template->method('render')->willReturn('');

        $request = (new ServerRequest())->withQueryParams(['limit' => '25', 'dir' => 'asc']);

        (new GetPostCollectionHandler($template, $postRepository, $categoryRepository))->handle($request);
    }

    /**
     * @return array<non-empty-string, mixed>
     * @throws Exception
     */
    private function capturedTemplateParams(ServerRequest $request): array
    {
        $captured = [];

        $template = $this->createStub(TemplateRendererInterface::class);
        $template->method('render')->willReturnCallback(
            function (string $name, array $params) use (&$captured): string {
                $captured = $params['data'];

                return '';
            }
        );

        $this->createHandler($template)->handle($request);

        return $captured;
    }

    /**
     * @throws Exception
     */
    private function createHandler(TemplateRendererInterface $template): GetPostCollectionHandler
    {
        $postRepository = $this->createStub(PostRepository::class);
        $postRepository->method('getArticles')->willReturn($this->createPaginator());

        $categoryRepository = $this->createStub(CategoryRepository::class);
        $categoryRepository->method('getCategories')->willReturn([]);

        return new GetPostCollectionHandler($template, $postRepository, $categoryRepository);
    }

    /**
     * @return DoctrinePaginator<mixed>
     * @throws Exception
     */
    private function createPaginator(): DoctrinePaginator
    {
        $query = $this->createStub(Query::class);
        $query->method('getResult')->willReturn([]);

        $paginator = $this->createStub(DoctrinePaginator::class);
        $paginator->method('count')->willReturn(0);
        $paginator->method('getQuery')->willReturn($query);

        return $paginator;
    }
}
