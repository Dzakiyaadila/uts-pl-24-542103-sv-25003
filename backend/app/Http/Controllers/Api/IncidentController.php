<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IncidentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $incidents = Incident::query()
            ->whereHas('endpoint', function ($query) use ($request) {
                $query->where('user_id', $request->user()->id);
            })
            ->with('endpoint:id,name')
            ->orderByDesc('opened_at')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'data' => $incidents->map(
                fn (Incident $incident): array => [
                    'id' => $incident->id,
                    'endpoint_id' => $incident->endpoint_id,
                    'endpoint_name' => $incident->endpoint->name,
                    'status' => $incident->resolved_at === null
                        ? 'open'
                        : 'resolved',
                    'opened_at' => $incident->opened_at->toISOString(),
                    'resolved_at' => $incident->resolved_at?->toISOString(),
                ]
            ),
        ]);
    }
}