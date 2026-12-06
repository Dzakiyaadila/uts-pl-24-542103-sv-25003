<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'cache' => $this->checkCache(),
        ];

        $healthy = ! in_array(
            'unhealthy',
            $checks,
            true
        );

        return response()->json([
            'status' => $healthy
                ? 'healthy'
                : 'unhealthy',

            'checks' => $checks,
        ], $healthy ? 200 : 503);
    }

    private function checkDatabase(): string
    {
        try {
            DB::select('SELECT 1');

            return 'healthy';

        } catch (Throwable) {
            Log::error('health.dependency_failed', [
                'actor' => 'system',
                'action' => 'health.check',
                'cause' => 'database_check_failed',
                'component' => 'database',
            ]);

            return 'unhealthy';
        }
    }

    private function checkCache(): string
    {
        try {
            $cache = Cache::store('redis');

            $key = 'healthcheck:'.Str::uuid();

            $value = Str::random(16);

            try {
                if (! $cache->put($key, $value, 10)) {
                    throw new RuntimeException(
                        'Cache write failed.'
                    );
                }

                if ($cache->get($key) !== $value) {
                    throw new RuntimeException(
                        'Cache read failed.'
                    );
                }

                if (! $cache->forget($key)) {
                    throw new RuntimeException(
                        'Cache delete failed.'
                    );
                }

            } finally {
                // TTL limits the lifetime of the key
                // if cleanup fails during an outage.
            }

            return 'healthy';

        } catch (Throwable) {
            Log::error('health.dependency_failed', [
                'actor' => 'system',
                'action' => 'health.check',
                'cause' => 'cache_check_failed',
                'component' => 'cache',
            ]);

            return 'unhealthy';
        }
    }
}
