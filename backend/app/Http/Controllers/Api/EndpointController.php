<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEndpointRequest;
use App\Http\Requests\UpdateEndpointRequest;
use App\Models\Endpoint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class EndpointController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $endpoints = $request->user()
            ->endpoints()
            ->with('latestCheck')
            ->latest()
            ->get();

        return response()->json([
            'data' => $endpoints,
        ]);
    }

    public function store(
        StoreEndpointRequest $request
    ): JsonResponse {
        $endpoint = $request->user()
            ->endpoints()
            ->create($request->validated());

        Log::info('endpoint.created', [
            'actor' => 'user:'.$request->user()->id,
            'action' => 'endpoint.create',
            'cause' => 'created_successfully',
            'endpoint_id' => $endpoint->id,
        ]);

        return response()->json([
            'message' => 'Endpoint created successfully.',
            'data' => $endpoint->fresh(),
        ], 201);
    }

    public function show(
        Request $request,
        int $id
    ): JsonResponse {
        $endpoint = $this->findOwnedEndpoint($request, $id);

        return response()->json([
            'data' => $endpoint->load('latestCheck'),
        ]);
    }

    public function update(
        UpdateEndpointRequest $request,
        int $id
    ): JsonResponse {
        $endpoint = $this->findOwnedEndpoint($request, $id);

        $endpoint->update($request->validated());

        return response()->json([
            'message' => 'Endpoint updated successfully.',
            'data' => $endpoint->fresh(),
        ]);
    }

    public function destroy(
        Request $request,
        int $id
    ): Response {
        $endpoint = $this->findOwnedEndpoint($request, $id);

        $endpoint->delete();

        return response()->noContent();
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
