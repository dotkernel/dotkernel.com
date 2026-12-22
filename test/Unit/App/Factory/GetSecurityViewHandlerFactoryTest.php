<?php

declare(strict_types=1);

namespace LightTest\Unit\App\Factory;

use Laminas\Diactoros\ServerRequest;
use Light\App\Factory\GetSecurityViewHandlerFactory;
use Light\App\Handler\GetSecurityViewHandler;
use Light\Blog\Repository\CategoryRepository;
use Light\Blog\Repository\PostRepository;
use LightTest\Unit\UnitTest;
use Mezzio\Template\TemplateRendererInterface;
use PHPUnit\Framework\MockObject\Exception;
use Psr\Container\ContainerInterface;
use ReflectionProperty;

use function array_key_exists;
use function sprintf;

class GetSecurityViewHandlerFactoryTest extends UnitTest
{
    /**
     * @throws Exception
     */
    public function testInvokeWiresEveryDependency(): void
    {
        $dependencies = [
            TemplateRendererInterface::class => $this->createStub(TemplateRendererInterface::class),
            CategoryRepository::class        => $this->createStub(CategoryRepository::class),
            PostRepository::class            => $this->createStub(PostRepository::class),
        ];

        $container = $this->createStub(ContainerInterface::class);
        $container
            ->method('get')
            ->willReturnCallback(function (string $id) use ($dependencies): object {
                $this->assertTrue(
                    array_key_exists($id, $dependencies),
                    sprintf('The factory asked the container for an unexpected service: %s', $id)
                );

                return $dependencies[$id];
            });

        $handler = (new GetSecurityViewHandlerFactory())($container);

        $this->assertSame($dependencies[TemplateRendererInterface::class], $this->readProperty($handler, 'template'));
        $this->assertSame(
            $dependencies[CategoryRepository::class],
            $this->readProperty($handler, 'categoryRepository')
        );
        $this->assertSame($dependencies[PostRepository::class], $this->readProperty($handler, 'postRepository'));
    }

    /**
     * @throws Exception
     */
    public function testTheHandlerItBuildsRendersTheSecurityPage(): void
    {
        $template = $this->createMock(TemplateRendererInterface::class);
        $template
            ->expects($this->once())
            ->method('render')
            ->with(GetSecurityViewHandler::TEMPLATE, $this->isArray())
            ->willReturn('<html lang="en"></html>');

        $categoryRepository = $this->createStub(CategoryRepository::class);
        $categoryRepository->method('getCategories')->willReturn([]);
        $categoryRepository->method('getCategoryResource')->willReturn(null);

        $postRepository = $this->createStub(PostRepository::class);
        $postRepository->method('getRecentPosts')->willReturn([]);

        $dependencies = [
            TemplateRendererInterface::class => $template,
            CategoryRepository::class        => $categoryRepository,
            PostRepository::class            => $postRepository,
        ];

        $container = $this->createStub(ContainerInterface::class);
        $container
            ->method('get')
            ->willReturnCallback(static fn (string $id): object => $dependencies[$id]);

        $response = (new GetSecurityViewHandlerFactory())($container)->handle(new ServerRequest());

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('<html lang="en"></html>', (string) $response->getBody());
    }

    private function readProperty(GetSecurityViewHandler $handler, string $name): mixed
    {
        return (new ReflectionProperty(GetSecurityViewHandler::class, $name))->getValue($handler);
    }
}
