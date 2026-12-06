<?php

namespace Tests\Feature;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    private function mockHealthyDatabase(): void
    {
        DB::shouldReceive('select')
            ->once()
            ->with('SELECT 1')
            ->andReturn([(object) ['result' => 1]]);
    }

    private function mockFailedDatabase(): void
    {
        DB::shouldReceive('select')
            ->once()
            ->with('SELECT 1')
            ->andThrow(new RuntimeException(
                'Database unavailable'
            ));
    }

    private function mockHealthyCache(): void
    {
        $repository = Mockery::mock(Repository::class);

        $storedValue = null;

        $repository->shouldReceive('put')
            ->once()
            ->andReturnUsing(
                function ($key, $value, $ttl) use (&$storedValue) {
                    $storedValue = $value;

                    return true;
                }
            );

        $repository->shouldReceive('get')
            ->once()
            ->andReturnUsing(
                function () use (&$storedValue) {
                    return $storedValue;
                }
            );

        $repository->shouldReceive('forget')
            ->once()
            ->andReturn(true);

        Cache::shouldReceive('store')
            ->once()
            ->with('redis')
            ->andReturn($repository);
    }

    private function mockFailedCache(): void
    {
        Cache::shouldReceive('store')
            ->once()
            ->with('redis')
            ->andThrow(new RuntimeException(
                'Cache unavailable'
            ));
    }

    public function test_health_returns_200_when_dependencies_are_healthy(): void
    {
        $this->mockHealthyDatabase();
        $this->mockHealthyCache();

        $this->getJson('/health')
            ->assertOk()
            ->assertExactJson([
                'status' => 'healthy',
                'checks' => [
                    'database' => 'healthy',
                    'cache' => 'healthy',
                ],
            ]);
    }

    public function test_health_returns_503_when_database_fails(): void
    {
        $this->mockFailedDatabase();
        $this->mockHealthyCache();

        $this->getJson('/health')
            ->assertStatus(503)
            ->assertExactJson([
                'status' => 'unhealthy',
                'checks' => [
                    'database' => 'unhealthy',
                    'cache' => 'healthy',
                ],
            ]);
    }

    public function test_health_returns_503_when_cache_fails(): void
    {
        $this->mockHealthyDatabase();
        $this->mockFailedCache();

        $this->getJson('/health')
            ->assertStatus(503)
            ->assertExactJson([
                'status' => 'unhealthy',
                'checks' => [
                    'database' => 'healthy',
                    'cache' => 'unhealthy',
                ],
            ]);
    }

    public function test_health_returns_503_when_both_dependencies_fail(): void
    {
        $this->mockFailedDatabase();
        $this->mockFailedCache();

        $this->getJson('/health')
            ->assertStatus(503)
            ->assertExactJson([
                'status' => 'unhealthy',
                'checks' => [
                    'database' => 'unhealthy',
                    'cache' => 'unhealthy',
                ],
            ]);
    }

    public function test_database_failure_generates_structured_error_log(): void
    {
        Log::spy();

        $this->mockFailedDatabase();
        $this->mockHealthyCache();

        $this->getJson('/health')
            ->assertStatus(503);

        Log::shouldHaveReceived('error')
            ->once()
            ->with('health.dependency_failed', [
                'actor' => 'system',
                'action' => 'health.check',
                'cause' => 'database_check_failed',
                'component' => 'database',
            ]);
    }

    public function test_cache_failure_generates_structured_error_log(): void
    {
        Log::spy();

        $this->mockHealthyDatabase();
        $this->mockFailedCache();

        $this->getJson('/health')
            ->assertStatus(503);

        Log::shouldHaveReceived('error')
            ->once()
            ->with('health.dependency_failed', [
                'actor' => 'system',
                'action' => 'health.check',
                'cause' => 'cache_check_failed',
                'component' => 'cache',
            ]);
    }
}
