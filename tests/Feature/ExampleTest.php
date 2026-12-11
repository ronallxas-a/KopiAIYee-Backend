<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_unauthenticated_api_request_without_json_header_returns_401_json_not_500(): void
    {
        $response = $this->get('/api/user');

        $response->assertStatus(401)
            ->assertJsonPath('message', 'Unauthenticated.');
    }
}
