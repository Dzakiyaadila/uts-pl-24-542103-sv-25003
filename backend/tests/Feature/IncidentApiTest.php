<?php

namespace Tests\Feature;

use App\Models\Endpoint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class IncidentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_list_only_owned_incidents(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $endpoint = Endpoint::factory()
            ->for($user)
            ->create([
                'name' => 'Production API',
            ]);

        $otherEndpoint = Endpoint::factory()->create();

        // Incident milik pengguna yang sudah resolved.
        $resolvedIncident = $endpoint->incidents()->create([
            'opened_at' => now()->subHours(2),
            'resolved_at' => now()->subHour(),
        ]);

        // Incident milik pengguna yang masih open.
        $openIncident = $endpoint->incidents()->create([
            'opened_at' => now()->subMinutes(10),
            'resolved_at' => null,
        ]);

        // Incident milik pengguna lain.
        $otherIncident = $otherEndpoint->incidents()->create([
            'opened_at' => now(),
            'resolved_at' => null,
        ]);

        $this->getJson('/api/incidents')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'endpoint_id',
                        'endpoint_name',
                        'status',
                        'opened_at',
                        'resolved_at',
                    ],
                ],
            ])
            ->assertJsonPath(
                'data.0.id',
                $openIncident->id
            )
            ->assertJsonPath(
                'data.0.endpoint_id',
                $endpoint->id
            )
            ->assertJsonPath(
                'data.0.endpoint_name',
                'Production API'
            )
            ->assertJsonPath(
                'data.0.status',
                'open'
            )
            ->assertJsonPath(
                'data.0.resolved_at',
                null
            )
            ->assertJsonPath(
                'data.1.id',
                $resolvedIncident->id
            )
            ->assertJsonPath(
                'data.1.status',
                'resolved'
            )
            ->assertJsonMissing([
                'id' => $otherIncident->id,
            ]);
    }

    public function test_guest_cannot_access_incidents(): void
    {
        $this->getJson('/api/incidents')
            ->assertUnauthorized()
            ->assertJsonPath(
                'message',
                'Unauthenticated.'
            );
    }

    public function test_user_without_incidents_receives_empty_list(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        // Incident tersedia, tetapi bukan milik pengguna.
        $otherEndpoint = Endpoint::factory()->create();

        $otherEndpoint->incidents()->create([
            'opened_at' => now(),
            'resolved_at' => null,
        ]);

        $this->getJson('/api/incidents')
            ->assertOk()
            ->assertExactJson([
                'data' => [],
            ]);
    }
}