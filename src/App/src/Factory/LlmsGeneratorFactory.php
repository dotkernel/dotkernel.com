<?php

declare(strict_types=1);

namespace Light\App\Factory;

use Light\App\Helper\ConfigValue;
use Light\App\Service\LlmsGenerator;
use Light\Blog\Repository\PostRepository;
use Psr\Container\ContainerInterface;

use function assert;

class LlmsGeneratorFactory
{
    public function __invoke(ContainerInterface $container): LlmsGenerator
    {
        $postRepository = $container->get(PostRepository::class);
        assert($postRepository instanceof PostRepository);

        $config = $container->get('config');

        return new LlmsGenerator(
            $postRepository,
            ConfigValue::requiredString($config, 'llms', 'sourceDir'),
            ConfigValue::requiredString($config, 'llms', 'indexFile'),
            $config['application']['url'] ?? '',
            ConfigValue::optionalString($config, 'llms', 'pagesDir'),
            $config['application']['meta']['title'] ?? 'Dotkernel',
        );
    }
}
