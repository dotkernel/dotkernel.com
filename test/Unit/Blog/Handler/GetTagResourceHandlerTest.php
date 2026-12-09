<?php

declare(strict_types=1);

namespace LightTest\Unit\Blog\Handler;

use Doctrine\ORM\Query;
use Doctrine\ORM\Tools\Pagination\Paginator as DoctrinePaginator;
use Fig\Http\Message\StatusCodeInterface;
use Laminas\Diactoros\Response\HtmlResponse;
use Laminas\Diactoros\ServerRequest;
use Light\Blog\Entity\Category;
use Light\Blog\Entity\Tag;
use Light\Blog\Handler\GetTagResourceHandler;
use Light\Blog\Repository\CategoryRepository;
use Light\Blog\Repository\TagRepository;
use Light\Blog\Service\BlogServiceInterface;
use LightTest\Unit\UnitTest;
use Mezzio\Template\TemplateRendererInterface;
use PHPUnit\Framework\MockObject\Exception;
use RuntimeException;

class GetTagResourceHandlerTest extends UnitTest
{
    /**
     * @throws Exception
     */
    public function testHandleReturnsNotFoundWhenTheTagDoesNotExist(): void
    {
        $categories = [$this->createStub(Category::class)];

        $categoryRepository = $this->createStub(CategoryRepository::class);
        $categoryRepository->method('getCategories')->willReturn($categories);

        $tagRepository = $this->createMock(TagRepository::class);
        $tagRepository->expects($this->once())->method('getTagResource')->with('php')->willReturn(null);
        $tagRepository->expects($this->never())->method('getTagPost');

        $template = $this->createMock(TemplateRendererInterface::class);
        $template->expects($this->never())->method('render');

        $blogService = $this->createMock(BlogServiceInterface::class);
        $blogService->expects($this->once())
            ->method('notFound')
            ->with($categories)
            ->willReturn(new HtmlResponse('', StatusCodeInterface::STATUS_NOT_FOUND));

        $handler  = new GetTagResourceHandler($template, $tagRepository, $categoryRepository, $blogService);
        $response = $handler->handle($this->createRequest());

        $this->assertSame(404, $response->getStatusCode());
    }

    /**
     * @throws Exception
     */
    public function testHandleRendersTheTagResourceTemplate(): void
    {
        $template = $this->createMock(TemplateRendererInterface::class);
        $template->expects($this->once())
            ->method('render')
            ->with('page::tag-resource', $this->anything())
            ->willReturn('<html lang="en"></html>');

        $blogService = $this->createMock(BlogServiceInterface::class);
        $blogService->expects($this->never())->method('notFound');

        $response = $this->createHandler($template, $blogService)->handle($this->createRequest());

        $this->assertInstanceOf(HtmlResponse::class, $response);
        $this->assertSame(200, $response->getStatusCode());
    }

    /**
     * A render error is a server error. It must reach the error handler, which logs it,
     * and must not show as "page not found".
     *
     * @throws Exception
     */
    public function testHandleLetsRenderErrorsReachTheErrorHandler(): void
    {
        $template = $this->createStub(TemplateRendererInterface::class);
        $template->method('render')->willThrowException(new RuntimeException('no template'));

        $blogService = $this->createMock(BlogServiceInterface::class);
        $blogService->expects($this->never())->method('notFound');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('no template');

        $this->createHandler($template, $blogService)->handle($this->createRequest());
    }

    /**
     * @throws Exception
     */
    public function testHandleTurnsThePageQueryParameterIntoAnOffset(): void
    {
        $tagRepository = $this->createMock(TagRepository::class);
        $tagRepository->method('getTagResource')->willReturn($this->createStub(Tag::class));
        $tagRepository->expects($this->once())
            ->method('getTagPost')
            ->with($this->anything(), $this->callback(
                static fn (array $params): bool => $params['page'] === 2 && $params['offset'] === 10
            ))
            ->willReturn($this->createPaginator());

        $categoryRepository = $this->createStub(CategoryRepository::class);
        $categoryRepository->method('getCategories')->willReturn([]);

        $template = $this->createStub(TemplateRendererInterface::class);
        $template->method('render')->willReturn('');

        $blogService = $this->createStub(BlogServiceInterface::class);

        $request = $this->createRequest()->withQueryParams(['page' => '2']);

        (new GetTagResourceHandler($template, $tagRepository, $categoryRepository, $blogService))
            ->handle($request);
    }

    /**
     * @throws Exception
     */
    private function createHandler(
        TemplateRendererInterface $template,
        BlogServiceInterface $blogService,
    ): GetTagResourceHandler {
        $tagRepository = $this->createStub(TagRepository::class);
        $tagRepository->method('getTagResource')->willReturn($this->createStub(Tag::class));
        $tagRepository->method('getTagPost')->willReturn($this->createPaginator());

        $categoryRepository = $this->createStub(CategoryRepository::class);
        $categoryRepository->method('getCategories')->willReturn([]);

        return new GetTagResourceHandler($template, $tagRepository, $categoryRepository, $blogService);
    }

    private function createRequest(): ServerRequest
    {
        return (new ServerRequest())->withAttribute('slug', 'php');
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
