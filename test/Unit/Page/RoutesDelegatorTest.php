<?php

declare(strict_types=1);

namespace LightTest\Unit\Page;

use Light\Page\Handler\GetPageViewHandler;
use Light\Page\RoutesDelegator;
use LightTest\Unit\Fixture\InMemoryContainer;
use LightTest\Unit\UnitTest;
use Mezzio\Application;
use Mezzio\Router\Route;
use Psr\Http\Server\MiddlewareInterface;

class RoutesDelegatorTest extends UnitTest
{
    public function testRegistersOneGetRoutePerConfiguredPage(): void
    {
        $container = new InMemoryContainer([
            'config' => [
                'routes' => [
                    'page' => ['about' => 'about'],
                ],
            ],
        ]);

        $route = new Route(
            '/about/',
            $this->createStub(MiddlewareInterface::class),
            ['GET'],
            'page::about'
        );

        $app = $this->createMock(Application::class);
        $app->expects($this->once())
            ->method('get')
            ->with('/about/', GetPageViewHandler::class, 'page::about')
            ->willReturn($route);

        $result = (new RoutesDelegator())($container, Application::class, static fn (): Application => $app);

        $this->assertSame($app, $result);
    }
}
