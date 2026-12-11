<?php

declare(strict_types=1);

namespace Light\Blog\Handler;

use Fig\Http\Message\StatusCodeInterface;
use Laminas\Diactoros\Response\HtmlResponse;
use Laminas\Diactoros\Response\TextResponse;
use Light\App\Helper\MarkdownNegotiation;
use Light\App\Service\ArticleBodyCleaner;
use Light\App\Service\FaqExtractor;
use Light\App\Service\FrontMatter;
use Light\Blog\Enum\PostStatusEnum;
use Light\Blog\Repository\CategoryRepository;
use Light\Blog\Repository\PostRepository;
use Light\Blog\Service\BlogServiceInterface;
use Mezzio\Template\TemplateRendererInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Twig\Error\LoaderError;

use function file_get_contents;

class GetPostResourceHandler implements RequestHandlerInterface
{
    public function __construct(
        private readonly TemplateRendererInterface $template,
        private readonly PostRepository $articleRepository,
        private readonly CategoryRepository $categoryRepository,
        private readonly BlogServiceInterface $blogService,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $slug         = (string) $request->getAttribute('slug');
        $categorySlug = (string) $request->getAttribute('categorySlug');

        $categories = $this->categoryRepository->getCategories();
        $article    = $this->articleRepository->getArticleResource($slug, $categorySlug);
        if ($article === null) {
            return $this->blogService->notFound($categories);
        }
        if ($article->getStatus() === PostStatusEnum::Archived) {
            return $this->blogService->gone($categories);
        }
        if ($article->getStatus() !== PostStatusEnum::Published) {
            return $this->blogService->notFound($categories);
        }

        // Checked after the status, so that a draft or archived post gives the same answer in both formats.
        if (MarkdownNegotiation::wantsMarkdown($request)) {
            $markdownFile = $this->blogService->resolveMarkdownFilePath($categorySlug, $slug);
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

        $adjacent = $this->articleRepository->getAdjacentPosts($article);

        if ($article->isTwig()) {
            try {
                $html = $this->template->render(
                    "page::blog-resource/{$categorySlug}/{$slug}",
                    [
                        'article'      => $article,
                        'categories'   => $categories,
                        'previousPost' => $adjacent['previous'],
                        'nextPost'     => $adjacent['next'],
                        'faq'          => [],
                    ]
                );
            } catch (LoaderError) {
                // A Twig post without its template file does not exist for the visitor.
                // Other render errors go to the error handler, which logs them.
                return $this->blogService->notFound($categories);
            }

            return new HtmlResponse($html, StatusCodeInterface::STATUS_OK, ['Vary' => MarkdownNegotiation::VARY]);
        }

        $markdownFile = $this->blogService->resolveMarkdownFilePath($categorySlug, $slug);
        if ($markdownFile === null) {
            return $this->blogService->notFound($categories);
        }

        $parsed = FrontMatter::parse((string) file_get_contents($markdownFile));
        $faq    = FaqExtractor::extract(ArticleBodyCleaner::clean($parsed['body']));

        $html = $this->template->render(
            'page::markdown-article',
            [
                'article'      => $article,
                'categories'   => $categories,
                'previousPost' => $adjacent['previous'],
                'nextPost'     => $adjacent['next'],
                'content'      => $faq['body'],
                'faq'          => $faq['faq'],
            ]
        );

        return new HtmlResponse($html, StatusCodeInterface::STATUS_OK, ['Vary' => MarkdownNegotiation::VARY]);
    }
}
