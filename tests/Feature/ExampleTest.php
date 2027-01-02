<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * The app starts, and a request without a token is refused.
     *
     * @return void
     */
    public function test_the_visits_need_a_login()
    {
        $response = $this->getJson('/api/flutter/visits');

        $response->assertStatus(401);
    }
}
