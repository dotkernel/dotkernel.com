<?php

declare(strict_types=1);

namespace LightTest\Unit\Blog\Entity;

use Doctrine\ORM\Tools\SchemaValidator;
use LightTest\Unit\Fixture\SqliteEntityManager;
use LightTest\Unit\UnitTest;

class MappingTest extends UnitTest
{
    /**
     * Fails for mapping errors that `bin/doctrine orm:validate-schema` reports,
     * for example a bidirectional relation without `inversedBy`.
     */
    public function testTheEntityMappingIsValid(): void
    {
        $errors = (new SchemaValidator(SqliteEntityManager::create()))->validateMapping();

        $this->assertSame([], $errors);
    }
}
