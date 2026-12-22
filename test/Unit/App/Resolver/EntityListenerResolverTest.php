<?php

declare(strict_types=1);

namespace LightTest\Unit\App\Resolver;

use Light\App\Resolver\EntityListenerResolver;
use LightTest\Unit\Fixture\InMemoryContainer;
use LightTest\Unit\UnitTest;
use Psr\Container\NotFoundExceptionInterface;
use stdClass;

class EntityListenerResolverTest extends UnitTest
{
    public function testResolveReturnsTheListenerFromTheContainer(): void
    {
        $listener = new stdClass();
        $resolver = new EntityListenerResolver(new InMemoryContainer(['App\\PostListener' => $listener]));

        $this->assertSame($listener, $resolver->resolve('App\\PostListener'));
    }

    public function testResolveFailsForAListenerThatIsNotRegistered(): void
    {
        $resolver = new EntityListenerResolver(new InMemoryContainer());

        $this->expectException(NotFoundExceptionInterface::class);

        $resolver->resolve('App\\MissingListener');
    }
}
