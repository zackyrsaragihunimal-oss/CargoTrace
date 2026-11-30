<?php

namespace App\Http\Controllers\Api;

use App\Events\ShipmentLocationUpdated;
use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class LiveLocationController extends Controller
{
    /**
     * Store live GPS coordinates for a shipment.
     */
    public function store(Request $request, Shipment $shipment)
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $shipment->current_lat = $validated['latitude'];
        $shipment->current_lng = $validated['longitude'];
        $shipment->save();

        event(new ShipmentLocationUpdated($shipment));

        return response()->json(['message' => 'Live location updated'], 200);
    }
}
