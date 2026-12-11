<?php

declare(strict_types=1);

namespace Light\App\Service;

use DateTimeImmutable;
use DateTimeInterface;
use DOMDocument;
use DOMElement;
use Light\Blog\Repository\PostRepository;
use RuntimeException;

use function count;

class FeedGenerator
{
    public const CONTENT_TYPE = 'application/rss+xml; charset=UTF-8';

    private const MEDIA_NAMESPACE = 'http://search.yahoo.com/mrss/';
    private const ATOM_NAMESPACE  = 'http://www.w3.org/2005/Atom';

    public function __construct(
        private readonly PostRepository $postRepository,
        private readonly string $feedFile,
        private readonly string $baseUrl,
        private readonly string $title,
        private readonly string $description,
        private readonly string $image,
    ) {
    }

    public function getFeedFile(): string
    {
        return $this->feedFile;
    }

    public function write(): int
    {
        $posts = $this->postRepository->getPublishedPosts();

        $dom               = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;

        $rss = $dom->createElement('rss');
        $rss->setAttribute('version', '2.0');
        $rss->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:media', self::MEDIA_NAMESPACE);
        $rss->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:atom', self::ATOM_NAMESPACE);
        $dom->appendChild($rss);

        $channel = $dom->createElement('channel');
        $rss->appendChild($channel);

        $this->appendText($dom, $channel, 'title', $this->title);
        $this->appendText($dom, $channel, 'link', $this->baseUrl);
        $this->appendText($dom, $channel, 'description', $this->description);
        $this->appendText($dom, $channel, 'lastBuildDate', (new DateTimeImmutable())->format(DateTimeInterface::RSS));

        foreach ($posts as $post) {
            $link = $this->baseUrl . '/' . $post->getCategory()->getSlug() . '/' . $post->getSlug() . '/';

            $item = $dom->createElement('item');
            $channel->appendChild($item);

            $this->appendText($dom, $item, 'title', $post->getTitle());
            $this->appendText($dom, $item, 'link', $link);
            $tlDr = $post->getTlDr();
            $this->appendText($dom, $item, 'description', $tlDr !== null && $tlDr !== '' ? $tlDr : $post->getExcerpt());
            $this->appendText($dom, $item, 'pubDate', $post->getPostDate()->format(DateTimeInterface::RSS));
            // RSS 2.0 has no element for the update date. Atom's `updated` (RFC 3339) is the common extension.
            $updated = $dom->createElementNS(self::ATOM_NAMESPACE, 'atom:updated');
            $updated->appendChild($dom->createTextNode(
                $post->getUpdatedFormatted(DateTimeInterface::RFC3339) ??
                $post->getPostDate()->format(DateTimeInterface::RFC3339)
            ));
            $item->appendChild($updated);
            $this->appendText($dom, $item, 'guid', $link);

            $image = $post->getOpenGraphImage();
            $image = $image !== null && $image !== '' ? $this->baseUrl . $image : $this->image;

            if ($image !== '') {
                $media = $dom->createElementNS(self::MEDIA_NAMESPACE, 'media:content');
                $media->setAttribute('url', $image);
                $media->setAttribute('medium', 'image');
                $item->appendChild($media);
            }
        }

        if ($dom->save($this->feedFile) === false) {
            throw new RuntimeException('Unable to write RSS feed.');
        }

        return count($posts);
    }

    private function appendText(DOMDocument $dom, DOMElement $parent, string $name, string $text): void
    {
        $el = $dom->createElement($name);
        $el->appendChild($dom->createTextNode($text));
        $parent->appendChild($el);
    }
}
