<?php

declare(strict_types=1);

namespace LightTest\Unit\Blog\Handler;

use Fig\Http\Message\StatusCodeInterface;
use Laminas\Diactoros\Response\HtmlResponse;
use Laminas\Diactoros\ServerRequest;
use Light\Blog\Entity\Category;
use Light\Blog\Entity\Post;
use Light\Blog\Enum\PostStatusEnum;
use Light\Blog\Handler\GetPostResourceHandler;
use Light\Blog\Repository\CategoryRepository;
use Light\Blog\Repository\PostRepository;
use Light\Blog\Service\BlogServiceInterface;
use LightTest\Unit\UnitTest;
use Mezzio\Template\TemplateRendererInterface;
use PHPUnit\Framework\MockObject\Exception;
use Psr\Http\Message\ResponseInterface;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;

use function file_put_contents;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

class GetPostResourceHandlerTest extends UnitTest
{
    /**
     * @throws Exception
     */
    public function testHandleReturnsNotFoundWhenArticleDoesNotExist(): void
    {
        $response = $this->handle(null);

        $this->assertSame(404, $response->getStatusCode());
    }

    /**
     * @throws Exception
     */
    public function testHandleReturnsGoneWhenArticleIsArchived(): void
    {
        $article = $this->createStub(Post::class);
        $article->method('getStatus')->willReturn(PostStatusEnum::Archived);

        $response = $this->handle($article);

        $this->assertSame(410, $response->getStatusCode());
    }

    /**
     * @throws Exception
     */
    public function testHandleReturnsNotFoundWhenArticleIsNotPublished(): void
    {
        $article = $this->createStub(Post::class);
        $article->method('getStatus')->willReturn(PostStatusEnum::Draft);

        $response = $this->handle($article);

        $this->assertSame(404, $response->getStatusCode());
    }

    /**
     * @throws Exception
     */
    public function testHandleReturnsTheMarkdownFileForAPublishedPostWhenAcceptRequestsIt(): void
    {
        $markdownFile = sys_get_temp_dir() . '/' . uniqid('dk-article-', true) . '.md';
        file_put_contents($markdownFile, '# A slug');

        $article = $this->createStub(Post::class);
        $article->method('getStatus')->willReturn(PostStatusEnum::Published);

        $blogService = $this->createMock(BlogServiceInterface::class);
        $blogService
            ->expects($this->once())
            ->method('resolveMarkdownFilePath')
            ->with('a-category', 'a-slug')
            ->willReturn($markdownFile);

        $postRepository = $this->createMock(PostRepository::class);
        $postRepository->expects($this->once())->method('getArticleResource')->willReturn($article);
        $postRepository->expects($this->never())->method('getAdjacentPosts');

        $categoryRepository = $this->createStub(CategoryRepository::class);
        $categoryRepository->method('getCategories')->willReturn([]);

        $handler = new GetPostResourceHandler(
            $this->createStub(TemplateRendererInterface::class),
            $postRepository,
            $categoryRepository,
            $blogService,
        );

        $response = $handler->handle(
            (new ServerRequest())
                ->withAttribute('slug', 'a-slug')
                ->withAttribute('categorySlug', 'a-category')
                ->withHeader('Accept', 'text/markdown')
        );

        unlink($markdownFile);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('text/markdown; charset=utf-8', $response->getHeaderLine('Content-Type'));
        $this->assertSame('Accept', $response->getHeaderLine('Vary'));
        $this->assertSame('# A slug', (string) $response->getBody());
    }

    /**
     * @throws Exception
     */
    public function testHandleReturnsNotFoundForADraftPostWhenAcceptRequestsMarkdown(): void
    {
        $article = $this->createStub(Post::class);
        $article->method('getStatus')->willReturn(PostStatusEnum::Draft);

        $postRepository = $this->createStub(PostRepository::class);
        $postRepository->method('getArticleResource')->willReturn($article);

        $categoryRepository = $this->createStub(CategoryRepository::class);
        $categoryRepository->method('getCategories')->willReturn([]);

        $blogService = $this->createMock(BlogServiceInterface::class);
        $blogService->expects($this->never())->method('resolveMarkdownFilePath');
        $blogService->expects($this->once())->method('notFound')
            ->willReturn(new HtmlResponse('<html lang="en"></html>', StatusCodeInterface::STATUS_NOT_FOUND));

        $handler = new GetPostResourceHandler(
            $this->createStub(TemplateRendererInterface::class),
            $postRepository,
            $categoryRepository,
            $blogService,
        );

        $response = $handler->handle(
            (new ServerRequest())
                ->withAttribute('slug', 'a-slug')
                ->withAttribute('categorySlug', 'a-category')
                ->withHeader('Accept', 'text/markdown')
        );

        $this->assertSame(404, $response->getStatusCode());
    }

    /**
     * @throws Exception
     */
    public function testHandleReturnsNotFoundWhenTheTwigTemplateOfThePostIsMissing(): void
    {
        $template = $this->createStub(TemplateRendererInterface::class);
        $template->method('render')->willThrowException(new LoaderError('Unable to find template.'));

        $response = $this->handleTwigPost($template);

        $this->assertSame(404, $response->getStatusCode());
    }

    /**
     * @throws Exception
     */
    public function testHandleLetsOtherRenderErrorsReachTheErrorHandler(): void
    {
        $template = $this->createStub(TemplateRendererInterface::class);
        $template->method('render')->willThrowException(new RuntimeError('Variable "x" does not exist.'));

        $this->expectException(RuntimeError::class);

        $this->handleTwigPost($template);
    }

    /**
     * @throws Exception
     */
    public function testHandleFallsBackToHtmlWhenNoMarkdownFileExistsForTheRequestedArticle(): void
    {
        $article = $this->createStub(Post::class);
        $article->method('getStatus')->willReturn(PostStatusEnum::Draft);

        $response = $this->handle($article, withAccept: 'text/markdown');

        $this->assertStringContainsString('text/html', $response->getHeaderLine('Content-Type'));
    }

    /**
     * @throws Exception
     */
    public function testHandleRendersTheTwigTemplateWhenTheArticleIsFlaggedAsTwig(): void
    {
        $article = $this->createStub(Post::class);
        $article->method('getStatus')->willReturn(PostStatusEnum::Published);
        $article->method('isTwig')->willReturn(true);

        $postRepository = $this->createStub(PostRepository::class);
        $postRepository->method('getArticleResource')->willReturn($article);
        $postRepository->method('getAdjacentPosts')->willReturn(['previous' => null, 'next' => null]);

        $categoryRepository = $this->createStub(CategoryRepository::class);
        $categoryRepository->method('getCategories')->willReturn([$this->createStub(Category::class)]);

        $template = $this->createMock(TemplateRendererInterface::class);
        $template->expects($this->once())
            ->method('render')
            ->with('page::blog-resource/a-category/a-slug', $this->anything())
            ->willReturn('<html lang="en">twig</html>');

        $handler = new GetPostResourceHandler(
            $template,
            $postRepository,
            $categoryRepository,
            $this->createStub(BlogServiceInterface::class),
        );

        $request  = (new ServerRequest())->withAttribute('slug', 'a-slug')->withAttribute('categorySlug', 'a-category');
        $response = $handler->handle($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('Accept', $response->getHeaderLine('Vary'));
    }

    /**
     * @throws Exception
     */
    public function testHandleRendersTheMarkdownArticleForAPublishedPost(): void
    {
        $markdownFile = sys_get_temp_dir() . '/' . uniqid('dk-article-', true) . '.md';
        file_put_contents($markdownFile, "---\ntitle: \"A Title\"\n---\n\n# A Title\n\nSome body content.");

        $article = $this->createStub(Post::class);
        $article->method('getStatus')->willReturn(PostStatusEnum::Published);
        $article->method('isTwig')->willReturn(false);

        $postRepository = $this->createStub(PostRepository::class);
        $postRepository->method('getArticleResource')->willReturn($article);
        $postRepository->method('getAdjacentPosts')->willReturn(['previous' => null, 'next' => null]);

        $categoryRepository = $this->createStub(CategoryRepository::class);
        $categoryRepository->method('getCategories')->willReturn([$this->createStub(Category::class)]);

        $template = $this->createMock(TemplateRendererInterface::class);
        $template->expects($this->once())
            ->method('render')
            ->with(
                'page::markdown-article',
                $this->callback(
                    static fn (array $params): bool => $params['content'] === 'Some body content.'
                        && $params['faq'] === []
                )
            )
            ->willReturn('<html lang="en">md</html>');

        $blogService = $this->createStub(BlogServiceInterface::class);
        $blogService->method('resolveMarkdownFilePath')->willReturn($markdownFile);

        $handler = new GetPostResourceHandler($template, $postRepository, $categoryRepository, $blogService);

        $request  = (new ServerRequest())->withAttribute('slug', 'a-slug')->withAttribute('categorySlug', 'a-category');
        $response = $handler->handle($request);

        $this->assertSame(200, $response->getStatusCode());

        unlink($markdownFile);
    }

    /**
     * @throws Exception
     */
    private function handleTwigPost(TemplateRendererInterface $template): ResponseInterface
    {
        $article = $this->createStub(Post::class);
        $article->method('getStatus')->willReturn(PostStatusEnum::Published);
        $article->method('isTwig')->willReturn(true);

        $postRepository = $this->createStub(PostRepository::class);
        $postRepository->method('getArticleResource')->willReturn($article);
        $postRepository->method('getAdjacentPosts')->willReturn(['previous' => null, 'next' => null]);

        $categoryRepository = $this->createStub(CategoryRepository::class);
        $categoryRepository->method('getCategories')->willReturn([]);

        $blogService = $this->createStub(BlogServiceInterface::class);
        $blogService->method('notFound')
            ->willReturn(new HtmlResponse('<html lang="en"></html>', StatusCodeInterface::STATUS_NOT_FOUND));

        $handler = new GetPostResourceHandler($template, $postRepository, $categoryRepository, $blogService);

        return $handler->handle(
            (new ServerRequest())->withAttribute('slug', 'a-slug')->withAttribute('categorySlug', 'a-category')
        );
    }

    /**
     * @throws Exception
     */
    private function handle(?Post $article, string $withAccept = ''): ResponseInterface
    {
        $categories = [$this->createStub(Category::class)];

        $postRepository = $this->createMock(PostRepository::class);
        $postRepository->expects($this->once())->method('getArticleResource')->willReturn($article);

        $categoryRepository = $this->createMock(CategoryRepository::class);
        $categoryRepository->expects($this->once())->method('getCategories')->willReturn($categories);

        $template = $this->createMock(TemplateRendererInterface::class);
        $template->expects($this->never())->method('render');

        $blogService = $this->createStub(BlogServiceInterface::class);
        $blogService->method('resolveMarkdownFilePath')->willReturn(null);
        $blogService->method('notFound')
            ->willReturn(new HtmlResponse('<html lang="en"></html>', StatusCodeInterface::STATUS_NOT_FOUND));
        $blogService->method('gone')
            ->willReturn(new HtmlResponse('<html lang="en"></html>', StatusCodeInterface::STATUS_GONE));

        $handler = new GetPostResourceHandler($template, $postRepository, $categoryRepository, $blogService);

        $request = (new ServerRequest())->withAttribute('slug', 'a-slug')->withAttribute('categorySlug', 'a-category');
        if ($withAccept !== '') {
            $request = $request->withHeader('Accept', $withAccept);
        }

        return $handler->handle($request);
    }
}
