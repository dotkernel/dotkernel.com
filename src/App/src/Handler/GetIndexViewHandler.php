<?php

declare(strict_types=1);

namespace Light\App\Handler;

use Fig\Http\Message\StatusCodeInterface;
use Laminas\Diactoros\Response\HtmlResponse;
use Laminas\Diactoros\Response\TextResponse;
use Light\App\Helper\MarkdownNegotiation;
use Light\Blog\Repository\PostRepository;
use Mezzio\Template\TemplateRendererInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

use function file_get_contents;
use function is_file;

class GetIndexViewHandler implements RequestHandlerInterface
{
    public function __construct(
        protected TemplateRendererInterface $template,
        protected PostRepository $postRepository,
        protected ?string $mdPagesPath,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if ($this->mdPagesPath !== null && MarkdownNegotiation::wantsMarkdown($request)) {
            $markdownFile = $this->mdPagesPath . '/index.md';
            if (is_file($markdownFile)) {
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

        $posts = $this->postRepository->getRecentPosts(3);
        return new HtmlResponse(
            $this->template->render('app::index', ['posts' => $posts]),
            StatusCodeInterface::STATUS_OK,
            ['Vary' => MarkdownNegotiation::VARY],
        );
    }
}
