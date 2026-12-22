<?php

declare(strict_types=1);

namespace LightTest\Unit\App\Service;

use Light\App\Service\FrontMatter;
use LightTest\Unit\UnitTest;
use PHPUnit\Framework\Attributes\DataProvider;

class FrontMatterTest extends UnitTest
{
    public function testParseSplitsTheYamlFrontMatterFromTheBody(): void
    {
        $raw = "---\ntitle: \"A Title\"\nlanguage: \"en\"\n---\n\n# A Title\n\nSome body content.";

        $result = FrontMatter::parse($raw);

        $this->assertSame(['title' => 'A Title', 'language' => 'en'], $result['meta']);
        $this->assertSame("# A Title\n\nSome body content.", $result['body']);
    }

    public function testParseReturnsTheWholeContentAsBodyWhenThereIsNoFrontMatter(): void
    {
        $result = FrontMatter::parse("# A Title\n\nSome body content.");

        $this->assertSame([], $result['meta']);
        $this->assertSame("# A Title\n\nSome body content.", $result['body']);
    }

    public function testParseDecodesYamlEscapes(): void
    {
        $result = FrontMatter::parse("---\ntitle: \"What \\\"Production Ready\\\" Means\"\n---\nBody");

        $this->assertSame('What "Production Ready" Means', $result['meta']['title']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function frontMatterWithoutAMapProvider(): iterable
    {
        yield 'a scalar' => ["---\njust text\n---\nBody"];
        yield 'a list' => ["---\n- a\n- b\n---\nBody"];
        yield 'invalid YAML' => ["---\ntitle: \"unclosed\n---\nBody"];
    }

    #[DataProvider('frontMatterWithoutAMapProvider')]
    public function testParseGivesNoMetadataWhenTheFrontMatterIsNotAMap(string $raw): void
    {
        $result = FrontMatter::parse($raw);

        $this->assertSame([], $result['meta']);
        $this->assertSame('Body', $result['body']);
    }
}
