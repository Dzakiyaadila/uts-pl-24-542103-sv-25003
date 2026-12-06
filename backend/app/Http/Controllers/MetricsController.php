<?php

namespace App\Http\Controllers;

use App\Services\MetricsService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Prometheus\RenderTextFormat;
use Throwable;

class MetricsController extends Controller
{
    public function __invoke(
        MetricsService $metrics
    ): Response {
        try {
            $renderer = new RenderTextFormat();

            $result = $renderer->render(
                $metrics->registry()->getMetricFamilySamples()
            );

            return response($result, 200, [
                'Content-Type' => RenderTextFormat::MIME_TYPE,
                'Cache-Control' => 'no-store',
            ]);
        } catch (Throwable $exception) {
            Log::error('metrics.export_failed', [
                'actor' => 'system',
                'action' => 'metrics.export',
                'cause' => 'metrics_collection_failed',
                'exception_type' => get_class($exception),
            ]);

            return response('Metrics unavailable', 503, [
                'Content-Type' => 'text/plain',
            ]);
        }
    }
}