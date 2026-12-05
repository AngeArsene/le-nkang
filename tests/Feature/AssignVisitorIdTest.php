<?php

namespace Tests\Feature;

use App\ValueObjects\VisitorId;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Verify visitor IDs are preserved or generated for HTTP requests.
 */
class AssignVisitorIdTest extends TestCase
{
    /**
     * Confirms a valid cookie value is preserved in the request and response.
     */
    public function testPreservesAValidVisitorIdInTheRequestAndCookie(): void
    {
        $value = '550e8400-e29b-41d4-a716-446655440000';

        $response = $this->withCookie('visitor_id', $value)->get('/');

        $response->assertOk();
        $response->assertCookie('visitor_id', $value);
        $this->assertInstanceOf(VisitorId::class, app(VisitorId::class));
        $this->assertSame($value, (string) app(VisitorId::class));
    }

    /**
     * Confirms an invalid cookie value is replaced with a generated UUID.
     */
    public function testGeneratesAVisitorIdForAnInvalidCookie(): void
    {
        $response = $this->withCookie('visitor_id', 'not-a-uuid')->get('/');

        $response->assertOk();
        $this->assertInstanceOf(VisitorId::class, app(VisitorId::class));
        $this->assertTrue(Str::isUuid((string) app(VisitorId::class)));
        $response->assertCookie('visitor_id', (string) app(VisitorId::class));
    }
}
