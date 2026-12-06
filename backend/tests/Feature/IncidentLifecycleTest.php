<?php

namespace Tests\Feature;

use App\Models\Endpoint;
use App\Models\Incident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class IncidentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'endpointwatch.allowed_urls' => [
                'https://example.com',
            ],
        ]);

        Http::preventStrayRequests();
    }

    private function createOwnedEndpoint(): Endpoint
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        return Endpoint::factory()
            ->for($user)
            ->create([
                'url' => 'https://example.com',
                'expected_status' => 200,
                'latency_threshold_ms' => 30000,
                'expect_json' => false,
                'is_active' => true,
            ]);
    }

    private function runCheck(
        Endpoint $endpoint,
        bool $expectedSuccess
    ): void {
        $this->postJson(
            "/api/endpoints/{$endpoint->id}/check"
        )
            ->assertCreated()
            ->assertJsonPath(
                'data.is_success',
                $expectedSuccess
            );
    }

    public function test_one_or_two_failures_do_not_create_incident(): void
    {
        $endpoint = $this->createOwnedEndpoint();

        Http::fake([
            '*' => Http::response('Unavailable', 503),
        ]);

        $this->runCheck($endpoint, false);
        $this->assertDatabaseCount('incidents', 0);

        $this->runCheck($endpoint, false);
        $this->assertDatabaseCount('incidents', 0);
    }

    public function test_third_consecutive_failure_opens_incident(): void
    {
        $endpoint = $this->createOwnedEndpoint();

        Http::fake([
            '*' => Http::response('Unavailable', 503),
        ]);

        $this->runCheck($endpoint, false);
        $this->runCheck($endpoint, false);

        $this->assertDatabaseCount('incidents', 0);

        $this->runCheck($endpoint, false);

        $this->assertDatabaseCount('incidents', 1);

        $this->assertDatabaseHas('incidents', [
            'endpoint_id' => $endpoint->id,
            'resolved_at' => null,
        ]);

        $this->assertSame(
            3,
            $endpoint->fresh()->consecutive_failures
        );

        $this->assertTrue(
            Incident::firstOrFail()->opened_at->equalTo(
                $endpoint->fresh()->latestCheck->checked_at
            )
        );
    }

    public function test_further_failures_do_not_create_duplicate_incidents(): void
    {
        $endpoint = $this->createOwnedEndpoint();

        Http::fake([
            '*' => Http::response('Unavailable', 503),
        ]);

        for ($i = 0; $i < 3; $i++) {
            $this->runCheck($endpoint, false);
        }

        $this->assertDatabaseCount('incidents', 1);

        $incident = Incident::firstOrFail();

        $this->runCheck($endpoint, false);
        $this->runCheck($endpoint, false);

        $this->assertDatabaseCount('incidents', 1);

        $this->assertDatabaseHas('incidents', [
            'id' => $incident->id,
            'endpoint_id' => $endpoint->id,
            'resolved_at' => null,
        ]);

        $this->assertSame(
            5,
            $endpoint->fresh()->consecutive_failures
        );
    }

    public function test_success_resets_consecutive_failure_count(): void
    {
        $endpoint = $this->createOwnedEndpoint();

        Http::fake([
            '*' => Http::sequence()
                ->push('Unavailable', 503)
                ->push('Unavailable', 503)
                ->push('Healthy', 200)
                ->push('Unavailable', 503)
                ->push('Unavailable', 503),
        ]);

        $this->runCheck($endpoint, false);
        $this->runCheck($endpoint, false);

        $this->assertSame(
            2,
            $endpoint->fresh()->consecutive_failures
        );

        $this->runCheck($endpoint, true);

        $this->assertSame(
            0,
            $endpoint->fresh()->consecutive_failures
        );

        $this->runCheck($endpoint, false);
        $this->runCheck($endpoint, false);

        $this->assertSame(
            2,
            $endpoint->fresh()->consecutive_failures
        );

        $this->assertDatabaseCount('incidents', 0);
    }

    public function test_successful_check_resolves_open_incident(): void
    {
        $endpoint = $this->createOwnedEndpoint();

        Http::fake([
            '*' => Http::sequence()
                ->push('Unavailable', 503)
                ->push('Unavailable', 503)
                ->push('Unavailable', 503)
                ->push('Healthy', 200),
        ]);

        for ($i = 0; $i < 3; $i++) {
            $this->runCheck($endpoint, false);
        }

        $this->assertDatabaseCount('incidents', 1);

        $incident = Incident::firstOrFail();

        $this->assertNull($incident->resolved_at);

        $this->travel(1)->minutes();

        $this->runCheck($endpoint, true);

        $incident->refresh();

        $this->assertNotNull($incident->resolved_at);

        $this->assertTrue(
            $incident->resolved_at->greaterThan(
                $incident->opened_at
            )
        );

        $this->assertSame(
            0,
            $endpoint->fresh()->consecutive_failures
        );

        $this->assertDatabaseCount('incidents', 1);
    }

    public function test_new_incident_can_open_after_previous_recovery(): void
    {
        $endpoint = $this->createOwnedEndpoint();

        Http::fake([
            '*' => Http::sequence()
                ->push('Unavailable', 503)
                ->push('Unavailable', 503)
                ->push('Unavailable', 503)
                ->push('Healthy', 200)
                ->push('Unavailable', 503)
                ->push('Unavailable', 503)
                ->push('Unavailable', 503),
        ]);

        for ($i = 0; $i < 3; $i++) {
            $this->runCheck($endpoint, false);
        }

        $this->assertDatabaseCount('incidents', 1);

        $this->runCheck($endpoint, true);

        $this->runCheck($endpoint, false);
        $this->runCheck($endpoint, false);

        $this->assertDatabaseCount('incidents', 1);

        $this->runCheck($endpoint, false);

        $this->assertDatabaseCount('incidents', 2);

        $this->assertSame(
            1,
            $endpoint->incidents()
                ->whereNotNull('resolved_at')
                ->count()
        );

        $this->assertSame(
            1,
            $endpoint->incidents()
                ->whereNull('resolved_at')
                ->count()
        );
    }
}