<?php

declare(strict_types=1);

namespace Machinjiri\Tests\Airtel;

use PHPUnit\Framework\TestCase;
use Mlangeni\Machinjiri\Services\Airtel\Reference;

class ReferenceTest extends TestCase
{
    public function testGenerateReturnsUlidString(): void
    {
        $reference = Reference::generate();

        $this->assertIsString($reference);
        $this->assertNotEmpty($reference);
    }

    public function testGenerateReturnsUniqueValues(): void
    {
        $first = Reference::generate();
        $second = Reference::generate();

        $this->assertNotSame($first, $second);
    }

    public function testGenerateReturnsUlidFormat(): void
    {
        $reference = Reference::generate();

        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{26}$/', $reference);
    }
}
