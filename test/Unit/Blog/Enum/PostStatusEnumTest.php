<?php

declare(strict_types=1);

namespace LightTest\Unit\Blog\Enum;

use Light\Blog\Enum\PostStatusEnum;
use LightTest\Unit\UnitTest;
use PHPUnit\Framework\Attributes\DataProvider;

class PostStatusEnumTest extends UnitTest
{
    public function testValuesReturnsEveryCaseValueInDeclarationOrder(): void
    {
        $this->assertSame(['draft', 'published', 'private', 'archived'], PostStatusEnum::values());
    }

    #[DataProvider('caseValues')]
    public function testEachCaseIsBackedByItsLowercaseName(PostStatusEnum $case, string $value): void
    {
        $this->assertSame($value, $case->value);
    }

    /**
     * @return array<string, array{PostStatusEnum, string}>
     */
    public static function caseValues(): array
    {
        return [
            'draft'     => [PostStatusEnum::Draft, 'draft'],
            'published' => [PostStatusEnum::Published, 'published'],
            'private'   => [PostStatusEnum::Private, 'private'],
            'archived'  => [PostStatusEnum::Archived, 'archived'],
        ];
    }

    public function testFromResolvesAStoredValueBackToItsCase(): void
    {
        $this->assertSame(PostStatusEnum::Published, PostStatusEnum::from('published'));
    }

    public function testTryFromReturnsNullForAValueThatIsNotACase(): void
    {
        $this->assertNull(PostStatusEnum::tryFrom('publish'));
    }
}
