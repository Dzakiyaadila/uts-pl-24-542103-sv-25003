<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class EndpointFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->words(3, true),
            'url' => 'https://example.com/health',
            'expected_status' => 200,
            'timeout_seconds' => 5,
            'latency_threshold_ms' => 1000,
            'expect_json' => false,
            'is_active' => true,
        ];
    }
}
