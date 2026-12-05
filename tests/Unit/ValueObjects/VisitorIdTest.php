<?php

namespace Tests\Unit\ValueObjects;

use App\ValueObjects\VisitorId;
use Illuminate\Support\Str;
use PHPUnit\Framework\TestCase;

/**
 * Verify visitor ID resolution and UUID generation behavior.
 */
class VisitorIdTest extends TestCase
{
    /**
     * Confirms resolution preserves a valid visitor UUID.
     */
    public function testPreservesAValidVisitorId(): void
    {
        $value = '550e8400-e29b-41d4-a716-446655440000';

        $visitorId = VisitorId::resolve($value);

        $this->assertSame($value, (string) $visitorId);
    }

    /**
     * Confirms resolution replaces an invalid string with a generated UUID.
     */
    public function testGeneratesAVisitorIdForAnInvalidValue(): void
    {
        $visitorId = VisitorId::resolve('not-a-uuid');

        $this->assertTrue(Str::isUuid((string) $visitorId));
    }

    /**
     * Confirms resolution replaces a null value with a generated UUID.
     */
    public function testGeneratesAVisitorIdForNull(): void
    {
        $visitorId = VisitorId::resolve(null);

        $this->assertTrue(Str::isUuid((string) $visitorId));
    }
}
