<?php

declare(strict_types=1);

namespace Light\App\Factory;

use Light\App\Handler\GetSecurityViewHandler;
use Light\Blog\Repository\CategoryRepository;
use Light\Blog\Repository\PostRepository;
use Mezzio\Template\TemplateRendererInterface;
use Psr\Container\ContainerInterface;

use function assert;

class GetSecurityViewHandlerFactory
{
    public function __invoke(ContainerInterface $container): GetSecurityViewHandler
    {
        $template = $container->get(TemplateRendererInterface::class);
        assert($template instanceof TemplateRendererInterface);

        $categoryRepository = $container->get(CategoryRepository::class);
        assert($categoryRepository instanceof CategoryRepository);

        $postRepository = $container->get(PostRepository::class);
        assert($postRepository instanceof PostRepository);

        return new GetSecurityViewHandler($template, $categoryRepository, $postRepository);
    }
}
