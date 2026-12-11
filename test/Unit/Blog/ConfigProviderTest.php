<?php

declare(strict_types=1);

namespace LightTest\Unit\Blog;

use Light\Blog\ConfigProvider;
use Light\Blog\RoutesDelegator;
use LightTest\Unit\UnitTest;
use Mezzio\Application;

use function class_exists;
use function is_callable;

class ConfigProviderTest extends UnitTest
{
    /** @var array<string, mixed> */
    private array $config;

    protected function setUp(): void
    {
        parent::setUp();

        $this->config = (new ConfigProvider())();
    }

    public function testConfigHasDependenciesDoctrineAndTemplates(): void
    {
        $this->assertArrayHasKey('dependencies', $this->config);
        $this->assertArrayHasKey('doctrine', $this->config);
        $this->assertArrayHasKey('templates', $this->config);
    }

    public function testTheRoutesDelegatorDecoratesTheApplication(): void
    {
        $this->assertSame(
            [Application::class => [RoutesDelegator::class]],
            $this->dependencies()['delegators'] ?? null
        );
    }

    public function testEveryFactoryIsAnInvokableClass(): void
    {
        $factories = $this->dependencies()['factories'] ?? [];
        $this->assertIsArray($factories);
        $this->assertNotEmpty($factories);

        foreach ($factories as $service => $factory) {
            $this->assertIsString($factory, (string) $service);
            $this->assertTrue(class_exists($factory), $factory . ' does not exist');
            $this->assertTrue(is_callable(new $factory()), $factory . ' is not invokable');
        }
    }

    public function testEveryAliasPointsToARegisteredFactory(): void
    {
        $dependencies = $this->dependencies();
        $factories    = $dependencies['factories'] ?? [];
        $aliases      = $dependencies['aliases'] ?? [];
        $this->assertIsArray($factories);
        $this->assertIsArray($aliases);

        foreach ($aliases as $alias => $target) {
            $this->assertArrayHasKey($target, $factories, (string) $alias);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function dependencies(): array
    {
        $dependencies = $this->config['dependencies'] ?? [];
        $this->assertIsArray($dependencies);

        return $dependencies;
    }
}
