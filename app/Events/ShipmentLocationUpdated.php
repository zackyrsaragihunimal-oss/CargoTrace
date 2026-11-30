<?php

namespace App\Events;

use App\Models\Shipment;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ShipmentLocationUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Shipment $shipment;

    /**
     * Create a new event instance.
     */
    public function __construct(Shipment $shipment)
    {
        $this->shipment = $shipment;
    }

    /**
     * Get the name of the queue on which to place the event.
     */
    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('shipment.' . $this->shipment->id);
    }

    /**
     * Data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'latitude' => $this->shipment->current_lat,
            'longitude' => $this->shipment->current_lng,
        ];
    }
}
