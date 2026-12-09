<?php

declare(strict_types=1);

namespace LightTest\Unit\App\Handler;

use Laminas\Diactoros\Response\XmlResponse;
use Laminas\Diactoros\ServerRequest;
use Light\App\Handler\GetFeedViewHandler;
use Light\App\Service\FeedGenerator;
use Light\Blog\Repository\CategoryRepository;
use LightTest\Unit\UnitTest;
use Mezzio\Template\TemplateRendererInterface;
use PHPUnit\Framework\MockObject\Exception;
use RuntimeException;

use function bin2hex;
use function dirname;
use function file_put_contents;
use function is_dir;
use function is_file;
use function mkdir;
use function random_bytes;
use function rmdir;
use function sprintf;
use function sys_get_temp_dir;
use function unlink;

use const DIRECTORY_SEPARATOR;

class GetFeedViewHandlerTest extends UnitTest
{
    private string $feedFile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->feedFile = sprintf(
            '%s%slight-feed-view-%s%sfeed.xml',
            sys_get_temp_dir(),
            DIRECTORY_SEPARATOR,
            bin2hex(random_bytes(8)),
            DIRECTORY_SEPARATOR
        );
    }

    protected function tearDown(): void
    {
        if (is_file($this->feedFile)) {
            unlink($this->feedFile);
        }

        $directory = dirname($this->feedFile);
        if (is_dir($directory)) {
            rmdir($directory);
        }

        parent::tearDown();
    }

    /**
     * @throws Exception
     */
    public function testHandleServesTheExistingFileWithoutRegenerating(): void
    {
        $this->writeFeedFile('<rss><channel><title>cached</title></channel></rss>');

        $feedGenerator = $this->createMock(FeedGenerator::class);
        $feedGenerator->method('getFeedFile')->willReturn($this->feedFile);
        $feedGenerator->expects($this->never())->method('write');

        $response = $this->createHandler($feedGenerator)->handle(new ServerRequest());

        $this->assertInstanceOf(XmlResponse::class, $response);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('application/rss+xml; charset=UTF-8', $response->getHeaderLine('Content-Type'));
        $this->assertSame('<rss><channel><title>cached</title></channel></rss>', (string) $response->getBody());
    }

    /**
     * @throws Exception
     */
    public function testHandleGeneratesTheFeedWhenTheFileIsMissing(): void
    {
        $feedGenerator = $this->createMock(FeedGenerator::class);
        $feedGenerator->method('getFeedFile')->willReturn($this->feedFile);
        $feedGenerator->expects($this->once())->method('write')
            ->willReturnCallback(function (): int {
                $this->writeFeedFile('<rss><channel><title>fresh</title></channel></rss>');
                return 1;
            });

        $response = $this->createHandler($feedGenerator)->handle(new ServerRequest());

        $this->assertInstanceOf(XmlResponse::class, $response);
        $this->assertSame('<rss><channel><title>fresh</title></channel></rss>', (string) $response->getBody());
    }

    /**
     * @throws Exception
     */
    public function testHandleGeneratesTheFeedWhenTheExistingFileIsEmpty(): void
    {
        $this->writeFeedFile('');

        $feedGenerator = $this->createMock(FeedGenerator::class);
        $feedGenerator->method('getFeedFile')->willReturn($this->feedFile);
        $feedGenerator->expects($this->once())->method('write')
            ->willReturnCallback(function (): int {
                $this->writeFeedFile('<rss><channel><title>fresh</title></channel></rss>');
                return 1;
            });

        $this->createHandler($feedGenerator)->handle(new ServerRequest());
    }

    /**
     * @throws Exception
     */
    public function testHandleLetsAGenerationFailureReachTheErrorHandler(): void
    {
        $feedGenerator = $this->createStub(FeedGenerator::class);
        $feedGenerator->method('getFeedFile')->willReturn($this->feedFile);
        $feedGenerator->method('write')->willThrowException(new RuntimeException('boom'));

        $template = $this->createMock(TemplateRendererInterface::class);
        $template->expects($this->never())->method('render');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('boom');

        $this->createHandler($feedGenerator, $template, $this->createStub(CategoryRepository::class))
            ->handle(new ServerRequest());
    }

    /**
     * @throws Exception
     */
    private function createHandler(
        FeedGenerator $feedGenerator,
        ?TemplateRendererInterface $template = null,
        ?CategoryRepository $categoryRepository = null,
    ): GetFeedViewHandler {
        return new GetFeedViewHandler(
            $template ?? $this->createStub(TemplateRendererInterface::class),
            $categoryRepository ?? $this->createStub(CategoryRepository::class),
            $feedGenerator,
        );
    }

    private function writeFeedFile(string $contents): void
    {
        $directory = dirname($this->feedFile);
        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        file_put_contents($this->feedFile, $contents);
    }
}
