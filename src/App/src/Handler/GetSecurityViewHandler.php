<?php

declare(strict_types=1);

namespace Light\App\Handler;

use Laminas\Diactoros\Response\HtmlResponse;
use Light\Blog\Repository\CategoryRepository;
use Light\Blog\Repository\PostRepository;
use Mezzio\Template\TemplateRendererInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

use function iterator_to_array;

class GetSecurityViewHandler implements RequestHandlerInterface
{
    public const string TEMPLATE = 'page::security';

    public const string CATEGORY_SLUG = 'security';

    public const int ARTICLE_LIMIT = 3;

    public function __construct(
        private readonly TemplateRendererInterface $template,
        private readonly CategoryRepository $categoryRepository,
        private readonly PostRepository $postRepository,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $category = $this->categoryRepository->getCategoryResource(self::CATEGORY_SLUG);

        $articles = [];
        if ($category !== null) {
            $articles = iterator_to_array($this->categoryRepository->getCategoryPost($category, [
                'dir'    => 'desc',
                'offset' => 0,
                'limit'  => self::ARTICLE_LIMIT,
            ]), false);
        }

        return new HtmlResponse(
            $this->template->render(self::TEMPLATE, [
                'posts'        => $this->postRepository->getRecentPosts(3),
                'categories'   => $this->categoryRepository->getCategories(),
                'category'     => $category,
                'articles'     => $articles,
                'articleLimit' => self::ARTICLE_LIMIT,
            ])
        );
    }
}
