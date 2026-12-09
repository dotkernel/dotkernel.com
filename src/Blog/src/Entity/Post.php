<?php

declare(strict_types=1);

namespace Light\Blog\Entity;

use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Light\App\Entity\AbstractEntity;
use Light\Blog\Enum\PostStatusEnum;
use Light\Blog\Repository\PostRepository;

#[ORM\Entity(repositoryClass: PostRepository::class)]
#[ORM\Table(name: 'post')]
#[ORM\HasLifecycleCallbacks]
class Post extends AbstractEntity
{
    #[ORM\Column(name: 'title', type: 'text')]
    private string $title;

    #[ORM\Column(name: 'slug', type: 'text', unique: true)]
    private string $slug;

    #[ORM\Column(name: 'post_date', type: 'datetime_immutable')]
    private DateTimeImmutable $postDate;

    #[ORM\Column(name: 'excerpt', type: 'text')]
    private string $excerpt;

    #[ORM\Column(name: 'tl_dr', type: 'text', nullable: true)]
    private ?string $tlDr = null;

    #[ORM\Column(
        name: 'status',
        type: 'post_status_enum',
        enumType: PostStatusEnum::class,
        options: ['default' => PostStatusEnum::Draft]
    )]
    private PostStatusEnum $status = PostStatusEnum::Draft;

    #[ORM\ManyToOne(targetEntity: Category::class, inversedBy: 'posts')]
    #[ORM\JoinColumn(name: 'category_id', referencedColumnName: 'id', nullable: false)]
    private Category $category;

    #[ORM\ManyToOne(targetEntity: Author::class)]
    #[ORM\JoinColumn(name: 'author_id', referencedColumnName: 'id', nullable: false)]
    private Author $author;

    #[ORM\Column(name: 'isObsolete', type: 'boolean')]
    private bool $isObsolete = false;

    #[ORM\Column(name: 'isTwig', type: 'boolean', options: ['default' => false])]
    private bool $isTwig = false;

    #[ORM\Column(name: 'opengraph_img', type: 'string', length: 255, nullable: true)]
    private ?string $openGraphImage = null;

    /** @var Collection<int, PostTag> */
    #[ORM\OneToMany(mappedBy: 'post', targetEntity: PostTag::class)]
    private Collection $postTags;

    public function __construct()
    {
        parent::__construct();

        $this->postTags = new ArrayCollection();
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): void
    {
        $this->slug = $slug;
    }

    public function getPostDate(): DateTimeImmutable
    {
        return $this->postDate;
    }

    public function setPostDate(DateTimeImmutable $postDate): void
    {
        $this->postDate = $postDate;
    }

    public function getStatus(): PostStatusEnum
    {
        return $this->status;
    }

    public function setStatus(PostStatusEnum $status): void
    {
        $this->status = $status;
    }

    public function getCategory(): Category
    {
        return $this->category;
    }

    public function setCategory(Category $category): void
    {
        $this->category = $category;
    }

    public function getAuthor(): Author
    {
        return $this->author;
    }

    public function setAuthor(Author $author): void
    {
        $this->author = $author;
    }

    public function getExcerpt(): string
    {
        return $this->excerpt;
    }

    public function setExcerpt(string $excerpt): void
    {
        $this->excerpt = $excerpt;
    }

    public function getTlDr(): ?string
    {
        return $this->tlDr;
    }

    public function setTlDr(?string $tlDr): void
    {
        $this->tlDr = $tlDr;
    }

    public function isObsolete(): bool
    {
        return $this->isObsolete;
    }

    public function setObsolete(bool $isObsolete): void
    {
        $this->isObsolete = $isObsolete;
    }

    public function isTwig(): bool
    {
        return $this->isTwig;
    }

    public function setTwig(bool $isTwig): void
    {
        $this->isTwig = $isTwig;
    }

    public function getOpenGraphImage(): ?string
    {
        return $this->openGraphImage;
    }

    public function setOpenGraphImage(?string $openGraphImage): void
    {
        $this->openGraphImage = $openGraphImage;
    }

    /**
     * @return Collection<int, PostTag>
     */
    public function getPostTags(): Collection
    {
        return $this->postTags;
    }

    /**
     * @return array{
     *     id: non-empty-string,
     *     title: string,
     *     slug: string,
     *     status: string,
     *     excerpt: string,
     *     tlDr: string|null,
     *     postDate: string,
     *     isObsolete: bool,
     *     isTwig: bool,
     *     openGraphImage: string|null,
     *     category: array{id: non-empty-string, name: string, slug: string},
     *     author: array{id: non-empty-string, name: string, slug: string, github: string|null}
     * }
     */
    public function getArrayCopy(): array
    {
        return [
            'id'             => $this->id->toString(),
            'title'          => $this->title,
            'slug'           => $this->slug,
            'status'         => $this->status->value,
            'excerpt'        => $this->excerpt,
            'tlDr'           => $this->tlDr,
            'isObsolete'     => $this->isObsolete,
            'isTwig'         => $this->isTwig,
            'openGraphImage' => $this->openGraphImage,
            'postDate'       => $this->postDate->format('Y-m-d H:i:s'),
            // Only the documented keys: Category::getArrayCopy() of each post would
            // load the whole category, and a copy of posts inside a category recursed.
            'category' => [
                'id'   => $this->category->getId()->toString(),
                'name' => $this->category->getName(),
                'slug' => $this->category->getSlug(),
            ],
            'author'   => $this->author->getArrayCopy(),
        ];
    }
}
