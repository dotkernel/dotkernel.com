<?php

declare(strict_types=1);

namespace LightTest\Unit\App\Helper;

use Laminas\Diactoros\ServerRequest;
use Light\App\Helper\MarkdownNegotiation;
use LightTest\Unit\UnitTest;
use PHPUnit\Framework\Attributes\DataProvider;

class MarkdownNegotiationTest extends UnitTest
{
    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function acceptProvider(): iterable
    {
        yield 'no header' => ['', false];
        yield 'html only' => ['text/html', false];
        yield 'markdown only' => ['text/markdown', true];
        yield 'markdown in a list' => ['text/html, text/markdown;q=0.9', true];
        yield 'markdown with spaces and case' => [' Text/Markdown ; Q=0.5', true];
        yield 'markdown with quality zero' => ['text/markdown;q=0', false];
        yield 'markdown with quality 0.0' => ['text/html, text/markdown; q=0.0', false];
        yield 'markdown with an invalid quality' => ['text/markdown;q=abc', false];
        yield 'markdown with another parameter' => ['text/markdown;charset=utf-8', true];
        yield 'a type that only starts with markdown' => ['text/markdownx', false];
        yield 'any text type' => ['text/*', false];
    }

    #[DataProvider('acceptProvider')]
    public function testWantsMarkdown(string $accept, bool $expected): void
    {
        $request = new ServerRequest();
        if ($accept !== '') {
            $request = $request->withHeader('Accept', $accept);
        }

        $this->assertSame($expected, MarkdownNegotiation::wantsMarkdown($request));
    }
}
