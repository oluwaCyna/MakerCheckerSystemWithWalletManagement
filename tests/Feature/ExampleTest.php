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

        $response->assertOk()
            ->assertSeeText('Create a company workspace')
            ->assertSeeText('Register as an administrator and invite your makers and checkers.')
            ->assertSeeText('External payments and receipts must be verified outside the application.');
    }
}
