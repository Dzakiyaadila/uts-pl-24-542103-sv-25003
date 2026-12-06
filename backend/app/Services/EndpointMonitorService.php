<?php

namespace App\Services;

use App\Models\Endpoint;
use App\Models\EndpointCheck;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EndpointMonitorService
{
    public function __construct(
        private readonly IncidentService $incidentService
    ) {}

    public function check(
        Endpoint $endpoint,
        string $actor = 'system'
    ): EndpointCheck {
        if (! in_array(
            $endpoint->url,
            config('endpointwatch.allowed_urls', []),
            true
        )) {
            return $this->saveResult(
                endpoint: $endpoint,
                actor: $actor,
                failureType: 'target_not_allowed',
                failureMessage: 'Target URL is not allowed.'
            );
        }

        $startedAt = hrtime(true);

        try {
            $response = Http::timeout($endpoint->timeout_seconds)
                ->connectTimeout(min(5, $endpoint->timeout_seconds))
                ->withoutRedirecting()
                ->acceptJson()
                ->get($endpoint->url);

            $responseTime = (int) round(
                (hrtime(true) - $startedAt) / 1_000_000
            );

            $statusCode = $response->status();

            if ($statusCode !== $endpoint->expected_status) {
                return $this->saveResult(
                    endpoint: $endpoint,
                    actor: $actor,
                    statusCode: $statusCode,
                    responseTime: $responseTime,
                    failureType: 'unexpected_status',
                    failureMessage: sprintf(
                        'Expected HTTP %d, received HTTP %d.',
                        $endpoint->expected_status,
                        $statusCode
                    )
                );
            }

            if ($responseTime > $endpoint->latency_threshold_ms) {
                return $this->saveResult(
                    endpoint: $endpoint,
                    actor: $actor,
                    statusCode: $statusCode,
                    responseTime: $responseTime,
                    failureType: 'latency_exceeded',
                    failureMessage: sprintf(
                        'Response time exceeded %d ms.',
                        $endpoint->latency_threshold_ms
                    )
                );
            }

            if ($endpoint->expect_json) {
                json_decode($response->body());

                if (json_last_error() !== JSON_ERROR_NONE) {
                    return $this->saveResult(
                        endpoint: $endpoint,
                        actor: $actor,
                        statusCode: $statusCode,
                        responseTime: $responseTime,
                        failureType: 'invalid_json',
                        failureMessage: 'Response is not valid JSON.'
                    );
                }
            }

            return $this->saveResult(
                endpoint: $endpoint,
                actor: $actor,
                statusCode: $statusCode,
                responseTime: $responseTime
            );

        } catch (ConnectionException) {
            $elapsedTime = (int) round(
                (hrtime(true) - $startedAt) / 1_000_000
            );

            return $this->saveResult(
                endpoint: $endpoint,
                actor: $actor,
                responseTime: $elapsedTime,
                failureType: 'connection_error',
                failureMessage: 'Connection failed or timed out.'
            );
        }
    }

    private function saveResult(
        Endpoint $endpoint,
        string $actor,
        ?int $statusCode = null,
        ?int $responseTime = null,
        ?string $failureType = null,
        ?string $failureMessage = null
    ): EndpointCheck {
        $check = DB::transaction(function () use (
            $endpoint,
            $statusCode,
            $responseTime,
            $failureType,
            $failureMessage
        ): EndpointCheck {
            $lockedEndpoint = Endpoint::query()
                ->lockForUpdate()
                ->findOrFail($endpoint->id);

            $check = $lockedEndpoint->checks()->create([
                'status_code' => $statusCode,
                'response_time_ms' => $responseTime,
                'is_success' => $failureType === null,
                'failure_type' => $failureType,
                'failure_message' => $failureMessage,
                'checked_at' => now(),
            ]);

            $this->incidentService->recordResult(
                $lockedEndpoint,
                $check
            );

            return $check;
        }, 3);

        $context = [
            'actor' => $actor,
            'action' => 'endpoint.check',
            'cause' => $failureType ?? 'all_checks_passed',
            'endpoint_id' => $endpoint->id,
            'check_id' => $check->id,
            'status_code' => $statusCode,
            'response_time_ms' => $responseTime,
        ];

        if ($check->is_success) {
            Log::info('endpoint.check_completed', $context);
        } else {
            Log::warning('endpoint.check_failed', $context);
        }

        return $check;
    }
}