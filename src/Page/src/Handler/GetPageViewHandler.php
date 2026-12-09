<?php

declare(strict_types=1);

namespace Light\Page\Handler;

use Fig\Http\Message\StatusCodeInterface;
use Laminas\Diactoros\Response\HtmlResponse;
use Laminas\Diactoros\Response\TextResponse;
use Light\App\Helper\MarkdownNegotiation;
use Light\Blog\Repository\CategoryRepository;
use Light\Blog\Repository\PostRepository;
use Light\Page\Service\PageServiceInterface;
use Mezzio\Router\RouteResult;
use Mezzio\Template\TemplateRendererInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;

use function file_get_contents;

class GetPageViewHandler implements RequestHandlerInterface
{
    public function __construct(
        protected TemplateRendererInterface $template,
        protected CategoryRepository $categoryRepository,
        protected PostRepository $postRepository,
        protected PageServiceInterface $pageService,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $routeResult = $request->getAttribute(RouteResult::class);
        $template    = $routeResult instanceof RouteResult ? $routeResult->getMatchedRouteName() : false;
        if ($template === false || $template === '') {
            throw new RuntimeException('The page handler needs a matched route. Route the request before dispatch.');
        }

        if (MarkdownNegotiation::wantsMarkdown($request)) {
            $markdownFile = $this->pageService->resolveMarkdownFilePath($template);
            if ($markdownFile !== null) {
                return new TextResponse(
                    (string) file_get_contents($markdownFile),
                    StatusCodeInterface::STATUS_OK,
                    [
                        'Content-Type' => MarkdownNegotiation::CONTENT_TYPE,
                        'Vary'         => MarkdownNegotiation::VARY,
                    ],
                );
            }
        }

        $posts      = $this->postRepository->getRecentPosts(3);
        $categories = $this->categoryRepository->getCategories();
        return new HtmlResponse(
            $this->template->render($template, [
                'posts'      => $posts,
                'categories' => $categories,
            ]),
            StatusCodeInterface::STATUS_OK,
            ['Vary' => MarkdownNegotiation::VARY],
        );
    }
}
