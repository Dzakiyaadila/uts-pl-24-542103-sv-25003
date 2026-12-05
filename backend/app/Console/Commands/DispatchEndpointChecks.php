<?php

namespace App\Console\Commands;

use App\Jobs\RunEndpointCheck;
use App\Models\Endpoint;
use Illuminate\Console\Command;

class DispatchEndpointChecks extends Command
{
    protected $signature = 'endpoints:dispatch-checks';

    protected $description =
        'Dispatch monitoring jobs for active endpoints';

    public function handle(): int
    {
        $count = 0;

        Endpoint::query()
            ->where('is_active', true)
            ->select('id')
            ->chunkById(100, function ($endpoints) use (&$count) {
                foreach ($endpoints as $endpoint) {
                    RunEndpointCheck::dispatch($endpoint->id);

                    $count++;
                }
            });

        $this->info(
            "Dispatch attempted for {$count} active endpoint(s)."
        );

        return self::SUCCESS;
    }
}
