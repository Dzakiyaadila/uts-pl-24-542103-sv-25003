<?php

namespace App\Services;

use Predis\Client;
use Prometheus\CollectorRegistry;
use Prometheus\Storage\Predis;

class MetricsService
{
    private ?CollectorRegistry $registry = null;

    public function registry(): CollectorRegistry
    {
        if ($this->registry !== null) {
            return $this->registry;
        }

        $client = new Client([
            'scheme' => 'tcp',
            'host' => config('metrics.storage.host'),
            'port' => config('metrics.storage.port'),
            'password' => config('metrics.storage.password'),
            'database' => config('metrics.storage.database'),
            'timeout' => config('metrics.storage.timeout'),
            'read_write_timeout' => config(
                'metrics.storage.read_write_timeout'
            ),
        ]);

        $adapter = Predis::fromExistingConnection($client);

        $this->registry = new CollectorRegistry($adapter);

        return $this->registry;
    }

    public function recordHttpRequest(
        string $method,
        string $route,
        int $status,
        float $duration
    ): void {
        $registry = $this->registry();
        $namespace = config('metrics.namespace');

        $counter = $registry->getOrRegisterCounter(
            $namespace,
            'http_requests_total',
            'Total HTTP requests processed by EndpointWatch.',
            ['method', 'route', 'status']
        );

        $counter->inc([
            $method,
            $route,
            (string) $status,
        ]);

        $histogram = $registry->getOrRegisterHistogram(
            $namespace,
            'http_request_duration_seconds',
            'HTTP request processing duration in seconds.',
            ['method', 'route'],
            [0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1, 2.5, 5, 10]
        );

        $histogram->observe($duration, [
            $method,
            $route,
        ]);
    }
}