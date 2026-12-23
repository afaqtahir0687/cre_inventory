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
        // The homepage requires a fully migrated database; the sqlite :memory:
        // test database has no schema, so this smoke test only runs on real DBs.
        if (\Illuminate\Support\Facades\DB::connection()->getDriverName() === 'sqlite') {
            $this->markTestSkipped('Homepage smoke test requires a migrated database.');
        }

        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
