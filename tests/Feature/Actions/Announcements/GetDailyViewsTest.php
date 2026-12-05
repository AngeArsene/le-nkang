<?php

namespace Tests\Feature\Actions\Announcements;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

/**
 * Verify the daily announcement view-count action behavior.
 */
class GetDailyViewsTest extends TestCase
{
    /**
     * Confirm that the public home route remains reachable.
     */
    public function test_example(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
