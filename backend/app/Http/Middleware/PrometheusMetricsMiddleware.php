<?php

namespace App\Http\Middleware;

use App\Services\MetricsService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PrometheusMetricsMiddleware
{
    private const START_TIME = 'metrics_start_time';

    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $request->attributes->set(
            self::START_TIME,
            microtime(true)
        );

        return $next($request);
    }

    public function terminate(
        Request $request,
        Response $response
    ): void {
        if ($request->is('metrics', 'health', 'up')) {
            return;
        }

        $startTime = $request->attributes->get(
            self::START_TIME
        );

        if ($startTime === null) {
            return;
        }

        $duration = microtime(true) - $startTime;

        $route = $request->route()?->uri() ?? 'unmatched';

        try {
            app(MetricsService::class)->recordHttpRequest(
                $request->method(),
                $route,
                $response->getStatusCode(),
                $duration
            );
        } catch (Throwable $exception) {
            Log::warning('metrics.record_failed', [
                'actor' => 'system',
                'action' => 'metrics.record',
                'cause' => 'metrics_storage_unavailable',
                'exception_type' => get_class($exception),
            ]);
        }
    }
}