<?php

namespace Tests\Feature;

use App\Models\Endpoint;
use App\Models\EndpointCheck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EndpointCheckApiTest extends TestCase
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

    private function createOwnedEndpoint(
        array $attributes = []
    ): Endpoint {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        return Endpoint::factory()
            ->for($user)
            ->create([
                'url' => 'https://example.com',
                'expected_status' => 200,
                'latency_threshold_ms' => 30000,
                ...$attributes,
            ]);
    }

    public function test_successful_check_is_saved(): void
    {
        $endpoint = $this->createOwnedEndpoint([
            'expect_json' => true,
        ]);

        Http::fake([
            '*' => Http::response([
                'status' => 'healthy',
            ], 200),
        ]);

        $this->postJson(
            "/api/endpoints/{$endpoint->id}/check"
        )
            ->assertCreated()
            ->assertJsonPath('data.is_success', true)
            ->assertJsonPath('data.status_code', 200)
            ->assertJsonPath('data.failure_type', null);

        $this->assertDatabaseHas('endpoint_checks', [
            'endpoint_id' => $endpoint->id,
            'status_code' => 200,
            'is_success' => true,
        ]);

        Http::assertSentCount(1);
    }

    public function test_unexpected_status_is_detected(): void
    {
        $endpoint = $this->createOwnedEndpoint();

        Http::fake([
            '*' => Http::response([
                'message' => 'Service unavailable',
            ], 503),
        ]);

        $this->postJson(
            "/api/endpoints/{$endpoint->id}/check"
        )
            ->assertCreated()
            ->assertJsonPath('data.is_success', false)
            ->assertJsonPath('data.status_code', 503)
            ->assertJsonPath(
                'data.failure_type',
                'unexpected_status'
            );
    }

    public function test_invalid_json_is_detected(): void
    {
        $endpoint = $this->createOwnedEndpoint([
            'expect_json' => true,
        ]);

        Http::fake([
            '*' => Http::response(
                '<html>Something went wrong</html>',
                200
            ),
        ]);

        $this->postJson(
            "/api/endpoints/{$endpoint->id}/check"
        )
            ->assertCreated()
            ->assertJsonPath('data.status_code', 200)
            ->assertJsonPath('data.is_success', false)
            ->assertJsonPath(
                'data.failure_type',
                'invalid_json'
            );
    }

    public function test_slow_response_is_detected(): void
    {
        $endpoint = $this->createOwnedEndpoint([
            'latency_threshold_ms' => 100,
        ]);

        Http::fake(function () {
            usleep(200000);

            return Http::response([
                'status' => 'healthy',
            ], 200);
        });

        $this->postJson(
            "/api/endpoints/{$endpoint->id}/check"
        )
            ->assertCreated()
            ->assertJsonPath('data.is_success', false)
            ->assertJsonPath(
                'data.failure_type',
                'latency_exceeded'
            );
    }

    public function test_connection_failure_is_saved(): void
    {
        $endpoint = $this->createOwnedEndpoint();

        Http::fake([
            '*' => Http::failedConnection(),
        ]);

        $this->postJson(
            "/api/endpoints/{$endpoint->id}/check"
        )
            ->assertCreated()
            ->assertJsonPath('data.is_success', false)
            ->assertJsonPath('data.status_code', null)
            ->assertJsonPath(
                'data.failure_type',
                'connection_error'
            );
    }

    public function test_disallowed_target_is_not_requested(): void
    {
        $endpoint = $this->createOwnedEndpoint([
            'url' => 'http://127.0.0.1',
        ]);

        Http::fake();

        $this->postJson(
            "/api/endpoints/{$endpoint->id}/check"
        )
            ->assertCreated()
            ->assertJsonPath('data.is_success', false)
            ->assertJsonPath(
                'data.failure_type',
                'target_not_allowed'
            );

        Http::assertNothingSent();
    }

    public function test_user_cannot_check_another_users_endpoint(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $endpoint = Endpoint::factory()->create();

        Http::fake();

        $this->postJson(
            "/api/endpoints/{$endpoint->id}/check"
        )->assertNotFound();

        Http::assertNothingSent();
    }

    public function test_user_can_view_check_history(): void
    {
        $endpoint = $this->createOwnedEndpoint();

        EndpointCheck::factory()
            ->count(3)
            ->for($endpoint)
            ->create();

        EndpointCheck::factory()->create();

        $this->getJson(
            "/api/endpoints/{$endpoint->id}/checks"
        )
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_user_cannot_view_another_users_history(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $endpoint = Endpoint::factory()->create();

        $this->getJson(
            "/api/endpoints/{$endpoint->id}/checks"
        )->assertNotFound();
    }
}
