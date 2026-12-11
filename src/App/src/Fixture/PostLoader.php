<?php

declare(strict_types=1);

namespace Light\App\Fixture;

use DateTimeImmutable;
use Doctrine\Common\DataFixtures\AbstractFixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Light\Blog\Entity\Author;
use Light\Blog\Entity\Category;
use Light\Blog\Entity\Post;
use Light\Blog\Enum\PostStatusEnum;
use RuntimeException;

use function file_get_contents;
use function html_entity_decode;
use function json_decode;
use function preg_replace;
use function strtolower;
use function trim;

use const ENT_QUOTES;

class PostLoader extends AbstractFixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        $jsonFile = __DIR__ . '/articles_cleaned.json';
        $contents = file_get_contents($jsonFile);

        if ($contents === false) {
            throw new RuntimeException("Unable to read file: {$jsonFile}");
        }

        $categories = json_decode($contents, true);

        $repository = $manager->getRepository(Post::class);
        $usedSlugs  = [];
        $postIndex  = 0;

        foreach ($categories as $cat) {
            /** @var Category $category */
            $category = $this->getReference('category_' . $cat['slug'], Category::class);

            foreach ($cat['articles'] as $articleData) {
                $postIndex++;

                $authorName = $articleData['author']['display_name'] ?? null;
                $authorSlug = $authorName ? $this->slugify($authorName) : null;
                if (! $authorSlug || ! $this->hasReference('author_' . $authorSlug, Author::class)) {
                    echo "SKIP (no author): {$articleData['post_title']}\n";
                    continue;
                }

                /** @var Author $author */
                $author   = $this->getReference('author_' . $authorSlug, Author::class);
                $title    = html_entity_decode($articleData['post_title'], ENT_QUOTES, 'UTF-8');
                $autoSlug = $this->slugify($title);

                if (isset($usedSlugs[$autoSlug])) {
                    $usedSlugs[$autoSlug]++;
                    $autoSlug .= '-' . $usedSlugs[$autoSlug];
                } else {
                    $usedSlugs[$autoSlug] = 1;
                }

                $customSlug = trim((string) ($articleData['post_slug'] ?? ''));
                $slug       = $customSlug !== '' ? $customSlug : $autoSlug;

                $status = match ($articleData['post_status']) {
                    'published' => PostStatusEnum::Published,
                    'private'   => PostStatusEnum::Private,
                    'archived'  => PostStatusEnum::Archived,
                    default     => PostStatusEnum::Draft,
                };

                $rawDate  = $articleData['post_date'] ?? '';
                $postDate = ! empty($rawDate) && $rawDate !== '0000-00-00 00:00:00'
                    ? new DateTimeImmutable($rawDate)
                    : new DateTimeImmutable();

                $excerpt      = $articleData['excerpt'] ?? '';
                $tlDr         = $articleData['tl_dr'] ?? '';
                $isObsolete   = (bool) ($articleData['isObsolete'] ?? false);
                $isTwig       = (bool) ($articleData['isTwig'] ?? false);
                $openGraphImg = $articleData['opengraph_img'] ?? null;

                $article = $repository->findOneBy(['slug' => $slug]);
                if ($article === null && $slug !== $autoSlug) {
                    // post was imported before post_slug was set: find it by the title-based slug
                    $article = $repository->findOneBy(['slug' => $autoSlug]);
                }

                if ($article === null) {
                    $article = new Post();
                    $article->setSlug($slug);
                    $article->setTitle($title);
                    $article->setPostDate($postDate);
                    $article->setStatus($status);
                    $article->setCategory($category);
                    $article->setAuthor($author);
                    $article->setExcerpt($excerpt);
                    $article->setTldr($tlDr);
                    $article->setObsolete($isObsolete);
                    $article->setTwig($isTwig);
                    $article->setOpenGraphImage($openGraphImg);

                    $manager->persist($article);
                    echo "CREATE: {$title}\n";
                } else {
                    $changed = false;

                    if ($article->getSlug() !== $slug) {
                        $article->setSlug($slug);
                        $changed = true;
                    }
                    if ($article->getTitle() !== $title) {
                        $article->setTitle($title);
                        $changed = true;
                    }
                    if ($article->getPostDate()->format('Y-m-d H:i:s') !== $postDate->format('Y-m-d H:i:s')) {
                        $article->setPostDate($postDate);
                        $changed = true;
                    }
                    if ($article->getStatus() !== $status) {
                        $article->setStatus($status);
                        $changed = true;
                    }
                    if ($article->getCategory() !== $category) {
                        $article->setCategory($category);
                        $changed = true;
                    }
                    if ($article->getAuthor() !== $author) {
                        $article->setAuthor($author);
                        $changed = true;
                    }
                    if ($article->getExcerpt() !== $excerpt) {
                        $article->setExcerpt($excerpt);
                        $changed = true;
                    }
                    if ($article->getTlDr() !== $tlDr) {
                        $article->setTldr($tlDr);
                        $changed = true;
                    }
                    if ($article->isObsolete() !== $isObsolete) {
                        $article->setObsolete($isObsolete);
                        $changed = true;
                    }
                    if ($article->isTwig() !== $isTwig) {
                        $article->setTwig($isTwig);
                        $changed = true;
                    }
                    if ($article->getOpenGraphImage() !== $openGraphImg) {
                        $article->setOpenGraphImage($openGraphImg);
                        $changed = true;
                    }

                    echo $changed ? "UPDATE: {$title}\n" : "UNCHANGED: {$title}\n";
                }

                $this->addReference('post_' . $postIndex, $article);
            }
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            AuthorLoader::class,
            CategoryLoader::class,
        ];
    }

    private function slugify(string $text): string
    {
        $text = strtolower(trim($text));
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        return trim($text, '-');
    }

    public function getOrder(): int
    {
        return 3;
    }
}
