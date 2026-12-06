<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Endpoint;
use App\Services\EndpointMonitorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EndpointCheckController extends Controller
{
    public function store(
        Request $request,
        int $id,
        EndpointMonitorService $monitor
    ): JsonResponse {
        $endpoint = $this->findOwnedEndpoint($request, $id);

        $check = $monitor->check(
            endpoint: $endpoint,
            actor: 'user:'.$request->user()->id
        );

        return response()->json([
            'message' => 'Endpoint check completed.',
            'data' => $check,
        ], 201);
    }

    public function index(
        Request $request,
        int $id
    ): JsonResponse {
        $endpoint = $this->findOwnedEndpoint($request, $id);

        $checks = $endpoint->checks()
            ->orderByDesc('checked_at')
            ->orderByDesc('id')
            ->paginate(50);

        return response()->json($checks);
    }

    private function findOwnedEndpoint(
        Request $request,
        int $id
    ): Endpoint {
        return $request->user()
            ->endpoints()
            ->findOrFail($id);
    }
}
