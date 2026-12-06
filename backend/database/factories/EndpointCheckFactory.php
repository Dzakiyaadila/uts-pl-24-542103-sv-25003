<?php

namespace Database\Factories;

use App\Models\Endpoint;
use Illuminate\Database\Eloquent\Factories\Factory;

class EndpointCheckFactory extends Factory
{
    public function definition(): array
    {
        return [
            'endpoint_id' => Endpoint::factory(),
            'status_code' => 200,
            'response_time_ms' => fake()->numberBetween(50, 500),
            'is_success' => true,
            'failure_type' => null,
            'failure_message' => null,
            'checked_at' => now(),
        ];
    }
}
