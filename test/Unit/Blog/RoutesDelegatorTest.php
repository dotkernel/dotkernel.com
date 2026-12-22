<?php

declare(strict_types=1);

namespace LightTest\Unit\Blog;

use Light\Blog\Handler\GetAuthorCollectionHandler;
use Light\Blog\Handler\GetAuthorResourceHandler;
use Light\Blog\Handler\GetCategoryCollectionHandler;
use Light\Blog\Handler\GetCategoryResourceHandler;
use Light\Blog\Handler\GetPostCollectionHandler;
use Light\Blog\Handler\GetPostResourceHandler;
use Light\Blog\Handler\GetTagResourceHandler;
use Light\Blog\RoutesDelegator;
use LightTest\Unit\Fixture\InMemoryContainer;
use LightTest\Unit\UnitTest;
use Mezzio\Application;
use Mezzio\Router\Route;
use PHPUnit\Framework\MockObject\Exception;
use Psr\Http\Server\MiddlewareInterface;

use function array_key_last;

class RoutesDelegatorTest extends UnitTest
{
    /**
     * @throws Exception
     */
    public function testRegistersTheBlogRoutesWithThePostRouteLast(): void
    {
        $registered = [];
        $route      = new Route('/any/', $this->createStub(MiddlewareInterface::class), ['GET'], 'any');

        $app = $this->createMock(Application::class);
        $app->expects($this->exactly(7))
            ->method('get')
            ->willReturnCallback(
                static function (string $path, mixed $middleware, ?string $name) use (&$registered, $route): Route {
                    $registered[$path] = [$middleware, $name];

                    return $route;
                }
            );

        $callback = static fn (): Application => $app;
        $result   = (new RoutesDelegator())(new InMemoryContainer(), Application::class, $callback);

        $this->assertSame($app, $result);
        $this->assertSame([
            '/blog/'                  => [[GetPostCollectionHandler::class], 'page::blog'],
            '/category/{slug}/'       => [[GetCategoryResourceHandler::class], 'page::category-resource'],
            '/categories/'            => [[GetCategoryCollectionHandler::class], 'page::categories'],
            '/authors/'               => [[GetAuthorCollectionHandler::class], 'page::authors'],
            '/author/{slug}/'         => [[GetAuthorResourceHandler::class], 'page::author-resource'],
            '/tag/{slug}/'            => [[GetTagResourceHandler::class], 'page::tag-resource'],
            '/{categorySlug}/{slug}/' => [[GetPostResourceHandler::class], 'page::blog-resource'],
        ], $registered);

        // The post route matches any two segments, so the fixed routes must come first.
        $this->assertSame('/{categorySlug}/{slug}/', array_key_last($registered));
    }
}
