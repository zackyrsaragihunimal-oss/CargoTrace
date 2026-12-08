<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Services\AisService;
use App\Services\ExternalWeatherService;
use App\Services\MaritimeNewsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MaritimeIntelApiController extends Controller
{
    public function aisOverview(Request $request, AisService $aisService): JsonResponse
    {
        if (! ($request->user()->isAdmin() || $request->user()->isOperator())) {
            return response()->json(['message' => __('maritime.common.forbidden')], 403);
        }

        return response()->json([
            'worker' => $aisService->getWorkerStatusSummary(),
            'corridor_vessels' => $aisService->getCorridorSnapshot(25),
        ]);
    }

    public function portWeather(Request $request, ExternalWeatherService $weatherService): JsonResponse
    {
        $port = null;
        if ($request->filled('port_id')) {
            $port = Location::find($request->integer('port_id'));
            if (! $port) {
                return response()->json(['message' => 'Port not found.'], 404);
            }
        }

        $lat = $port?->latitude !== null ? (float) $port->latitude : ($request->filled('lat') ? (float) $request->input('lat') : null);
        $lng = $port?->longitude !== null ? (float) $port->longitude : ($request->filled('lng') ? (float) $request->input('lng') : null);
        $label = $port ? "{$port->name} ({$port->city})" : $request->input('label');

        if ($lat === null || $lng === null) {
            return response()->json(['message' => 'Port or coordinates are required.'], 422);
        }

        return response()->json([
            'port' => $port?->only(['id', 'code', 'unlocode', 'name', 'city', 'country']),
            'weather' => $weatherService->getConditionsForCoordinates($lat, $lng, $label),
        ]);
    }

    public function news(Request $request, MaritimeNewsService $newsService): JsonResponse
    {
        $limit = min(50, max(1, $request->integer('limit', 12)));
        $portId = $request->filled('port_id') ? $request->integer('port_id') : null;
        $forceSync = $request->boolean('sync') && ($request->user()->isAdmin() || $request->user()->isOperator());

        $payload = $newsService->getLatestNews($limit, $portId, $forceSync);
        $items = $payload['items']->map(fn ($item) => $newsService->serializeArticle($item))->values()->all();

        return response()->json([
            'available' => $payload['available'],
            'feed_error' => $payload['feed_error'],
            'feed_health' => $payload['feed_health'],
            'data' => $items,
        ]);
    }
}
