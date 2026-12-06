<?php

namespace App\Jobs;

use App\Models\Endpoint;
use App\Services\EndpointMonitorService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RunEndpointCheck implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 45;

    public int $uniqueFor = 300;

    public function __construct(
        public int $endpointId
    ) {}

    public function uniqueId(): string
    {
        return (string) $this->endpointId;
    }

    public function handle(
        EndpointMonitorService $monitor
    ): void {
        $endpoint = Endpoint::query()
            ->whereKey($this->endpointId)
            ->where('is_active', true)
            ->first();

        if ($endpoint === null) {
            return;
        }

        $monitor->check(
            endpoint: $endpoint,
            actor: 'worker'
        );
    }
}
