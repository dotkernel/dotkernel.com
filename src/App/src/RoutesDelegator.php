<?php

declare(strict_types=1);

namespace Light\App;

use Light\App\Handler\GetCreateContactFormHandler;
use Light\App\Handler\GetFeedViewHandler;
use Light\App\Handler\GetIndexViewHandler;
use Light\App\Handler\GetMarkdownArticleHandler;
use Light\App\Handler\GetPackagesViewHandler;
use Light\App\Handler\GetSecurityViewHandler;
use Light\App\Handler\GetSitemapViewHandler;
use Light\App\Handler\PostCreateContactHandler;
use Mezzio\Application;
use Psr\Container\ContainerInterface;
use RKA\Middleware\IpAddress;

use function assert;

class RoutesDelegator
{
    public function __invoke(ContainerInterface $container, string $serviceName, callable $callback): Application
    {
        $app = $callback();
        assert($app instanceof Application);
        $app->get('/', [GetIndexViewHandler::class], 'app::index');
        $app->get('/feed/', [GetFeedViewHandler::class], 'app::feed');
        $app->get('/sitemap/', [GetSitemapViewHandler::class], 'app::sitemap');
        $app->get('/{categorySlug}/{slug}.md', [GetMarkdownArticleHandler::class], 'app::markdown-article');

        $app->get('/contact/', [GetCreateContactFormHandler::class], 'app::create-contact-form');
        $app->post('/contact/', [IpAddress::class, PostCreateContactHandler::class], 'app::create-contact');

        // Route name kept as `page::…` because `@layout/default.html.twig` links it by name.
        // The matching entry must stay out of `routes.page` in local.php to avoid a duplicate.
        $app->get(
            '/dotkernel-packages-oss-lifecycle/',
            [GetPackagesViewHandler::class],
            GetPackagesViewHandler::TEMPLATE
        );

        // Route name kept as `page::…` for the same reason. Keep it out of `routes.page` in
        // local.php: the page needs its own handler to list the security category articles.
        $app->get(
            '/security/',
            [GetSecurityViewHandler::class],
            GetSecurityViewHandler::TEMPLATE
        );

        return $app;
    }
}
