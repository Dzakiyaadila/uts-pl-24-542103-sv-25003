<?php

namespace App\Services;

use App\Models\Endpoint;
use App\Models\EndpointCheck;

class IncidentService
{
    private const FAILURE_THRESHOLD = 3;

    public function recordResult(
        Endpoint $endpoint,
        EndpointCheck $check
    ): void {
        if ($check->is_success) {
            $this->handleSuccess($endpoint, $check);

            return;
        }

        $this->handleFailure($endpoint, $check);
    }

    private function handleFailure(
        Endpoint $endpoint,
        EndpointCheck $check
    ): void {
        $endpoint->consecutive_failures++;

        $endpoint->save();

        if (
            $endpoint->consecutive_failures
            < self::FAILURE_THRESHOLD
        ) {
            return;
        }

        if ($endpoint->openIncident()->exists()) {
            return;
        }

        $endpoint->incidents()->create([
            'opened_at' => $check->checked_at,
            'resolved_at' => null,
        ]);
    }

    private function handleSuccess(
        Endpoint $endpoint,
        EndpointCheck $check
    ): void {
        $endpoint->consecutive_failures = 0;

        $endpoint->save();

        $incident = $endpoint->openIncident()->first();

        if ($incident === null) {
            return;
        }

        $incident->resolved_at = $check->checked_at;

        $incident->save();
    }
}