<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class EndpointLoggingTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_endpoint_creation_generates_info_log(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        Log::spy();

        config([
            'endpointwatch.allowed_urls' => [
                'https://example.com',
            ],
        ]);

        $response = $this->postJson('/api/endpoints', [
            'name' => 'Logging Test Endpoint',
            'url' => 'https://example.com',
            'expected_status' => 200,
            'timeout_seconds' => 10,
            'latency_threshold_ms' => 1000,
            'expect_json' => false,
            'is_active' => false,
        ]);

        $response->assertCreated();

        Log::shouldHaveReceived('info')
            ->once()
            ->with('endpoint.created', Mockery::on(
                function (array $context) use ($user, $response) {
                    return $context['actor'] === 'user:'.$user->id
                        && $context['action'] === 'endpoint.create'
                        && $context['cause'] === 'created_successfully'
                        && $context['endpoint_id'] === $response->json('data.id');
                }
            ));
    }

    public function test_invalid_endpoint_configuration_generates_warning_log(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        Log::spy();

        config([
            'endpointwatch.allowed_urls' => [
                'https://example.com',
            ],
        ]);

        $this->postJson('/api/endpoints', [
            'name' => 'Invalid Endpoint',
            'url' => 'https://invalid-target.example',
            'expected_status' => 200,
            'timeout_seconds' => 10,
            'latency_threshold_ms' => 1000,
            'expect_json' => false,
            'is_active' => false,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['url']);

        Log::shouldHaveReceived('warning')
            ->once()
            ->with('endpoint.validation_failed', [
                'actor' => 'user:'.$user->id,
                'action' => 'endpoint.create',
                'cause' => 'validation_failed',
                'invalid_fields' => ['url'],
            ]);
    }
}
