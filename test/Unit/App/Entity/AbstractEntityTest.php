<?php

declare(strict_types=1);

namespace LightTest\Unit\App\Entity;

use DateTimeImmutable;
use Light\Blog\Entity\Tag;
use LightTest\Unit\UnitTest;
use Ramsey\Uuid\Uuid;

/**
 * Tests the AbstractEntity behaviour through Tag, a real entity that adds nothing to it.
 */
class AbstractEntityTest extends UnitTest
{
    public function testTheConstructorAssignsAVersion7Uuid(): void
    {
        // The version is the first digit of the third group: xxxxxxxx-xxxx-7xxx-...
        $this->assertSame('7', (new Tag())->getId()->toString()[14]);
    }

    public function testSetIdReplacesTheId(): void
    {
        $id  = Uuid::uuid7();
        $tag = (new Tag())->setId($id);

        $this->assertSame($id, $tag->getId());
    }

    /**
     * Before persist, `created` is not set. The nullable getters must say so, not throw.
     */
    public function testTheTimestampsAreNullBeforePersist(): void
    {
        $tag = new Tag();

        $this->assertNull($tag->getCreated());
        $this->assertNull($tag->getCreatedFormatted());
        $this->assertNull($tag->getUpdated());
        $this->assertNull($tag->getUpdatedFormatted());
    }

    public function testThePrePersistCallbackSetsTheCreatedDate(): void
    {
        $before = new DateTimeImmutable();
        $tag    = new Tag();
        $tag->created();

        $created = $tag->getCreated();
        $this->assertInstanceOf(DateTimeImmutable::class, $created);
        $this->assertGreaterThanOrEqual($before, $created);
        $this->assertSame($created->format('Y-m-d'), $tag->getCreatedFormatted('Y-m-d'));
    }

    public function testThePreUpdateCallbackSetsTheUpdatedDate(): void
    {
        $tag = new Tag();
        $tag->touch();

        $updated = $tag->getUpdated();
        $this->assertInstanceOf(DateTimeImmutable::class, $updated);
        $this->assertSame($updated->format('Y-m-d'), $tag->getUpdatedFormatted('Y-m-d'));
    }

    public function testExchangeArrayCallsTheSettersAndSkipsUnknownProperties(): void
    {
        $tag = new Tag();
        $tag->exchangeArray([
            'name'    => 'PHP',
            'slug'    => 'php',
            'unknown' => 'ignored',
            'nothing' => ['ignored'],
        ]);

        $this->assertSame('PHP', $tag->getName());
        $this->assertSame('php', $tag->getSlug());
    }
}
