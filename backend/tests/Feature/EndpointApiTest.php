<?php

namespace Tests\Feature;

use App\Models\Endpoint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EndpointApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'endpointwatch.allowed_urls' => [
                'https://example.com',
                'https://example.org',
            ],
        ]);
    }

    private function payload(): array
    {
        return [
            'name' => 'Demo API',
            'url' => 'https://example.com',
            'expected_status' => 200,
            'timeout_seconds' => 5,
            'latency_threshold_ms' => 1000,
            'expect_json' => false,
            'is_active' => true,
        ];
    }

    public function test_guest_cannot_access_endpoints(): void
    {
        $this->getJson('/api/endpoints')
            ->assertUnauthorized();
    }

    public function test_user_can_create_endpoint(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson('/api/endpoints', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.name', 'Demo API');

        $this->assertDatabaseHas('endpoints', [
            'user_id' => $user->id,
            'name' => 'Demo API',
            'url' => 'https://example.com',
        ]);
    }

    public function test_user_can_list_only_owned_endpoints(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        Endpoint::factory()->for($user)->create();
        Endpoint::factory()->create();

        $this->getJson('/api/endpoints')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_user_can_view_owned_endpoint(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $endpoint = Endpoint::factory()
            ->for($user)
            ->create();

        $this->getJson("/api/endpoints/{$endpoint->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $endpoint->id);
    }

    public function test_user_cannot_access_another_users_endpoint(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $endpoint = Endpoint::factory()->create();

        $this->getJson("/api/endpoints/{$endpoint->id}")
            ->assertNotFound();

        $this->patchJson("/api/endpoints/{$endpoint->id}", [
            'name' => 'Unauthorized update',
        ])->assertNotFound();

        $this->deleteJson("/api/endpoints/{$endpoint->id}")
            ->assertNotFound();
    }

    public function test_invalid_configuration_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/endpoints', [
            ...$this->payload(),
            'expected_status' => 999,
            'timeout_seconds' => 0,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'expected_status',
                'timeout_seconds',
            ]);
    }

    public function test_non_allowlisted_url_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/endpoints', [
            ...$this->payload(),
            'url' => 'http://127.0.0.1',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('url');
    }

    public function test_user_can_update_owned_endpoint(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $endpoint = Endpoint::factory()
            ->for($user)
            ->create();

        $this->patchJson("/api/endpoints/{$endpoint->id}", [
            'name' => 'Updated API',
            'is_active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated API')
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('endpoints', [
            'id' => $endpoint->id,
            'name' => 'Updated API',
            'is_active' => false,
        ]);
    }

    public function test_user_can_delete_owned_endpoint(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $endpoint = Endpoint::factory()
            ->for($user)
            ->create();

        $this->deleteJson("/api/endpoints/{$endpoint->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('endpoints', [
            'id' => $endpoint->id,
        ]);
    }
}
