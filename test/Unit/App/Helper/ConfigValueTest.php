<?php

declare(strict_types=1);

namespace LightTest\Unit\App\Helper;

use Light\App\Helper\ConfigValue;
use LightTest\Unit\UnitTest;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

class ConfigValueTest extends UnitTest
{
    public function testRequiredStringReturnsTheValue(): void
    {
        $config = ['feed' => ['path' => '/var/www/public/feed.xml']];

        $this->assertSame('/var/www/public/feed.xml', ConfigValue::requiredString($config, 'feed', 'path'));
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidConfigProvider(): iterable
    {
        yield 'config is not an array' => [null];
        yield 'section is missing' => [[]];
        yield 'section is not an array' => [['feed' => 'x']];
        yield 'key is missing' => [['feed' => []]];
        yield 'value is false, as realpath() gives for a missing file' => [['feed' => ['path' => false]]];
        yield 'value is empty' => [['feed' => ['path' => '']]];
        yield 'value is an int' => [['feed' => ['path' => 1]]];
    }

    #[DataProvider('invalidConfigProvider')]
    public function testRequiredStringThrowsAndNamesTheKey(mixed $config): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Config key "feed.path" must be a non-empty string.');

        ConfigValue::requiredString($config, 'feed', 'path');
    }

    #[DataProvider('invalidConfigProvider')]
    public function testOptionalStringReturnsNullForAnInvalidValue(mixed $config): void
    {
        $this->assertNull(ConfigValue::optionalString($config, 'feed', 'path'));
    }

    public function testOptionalStringReturnsTheValue(): void
    {
        $config = ['llms' => ['pagesDir' => '/pages']];

        $this->assertSame('/pages', ConfigValue::optionalString($config, 'llms', 'pagesDir'));
    }
}
