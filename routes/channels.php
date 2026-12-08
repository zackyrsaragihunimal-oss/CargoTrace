<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    // Only active users may subscribe to their own private channel
    return $user->is_active && (int) $user->id === (int) $id;
});

Broadcast::channel('shipment.{id}', function ($user, $id) {
    $shipment = \App\Models\Shipment::find($id);
    if (! $shipment) {
        return false; // shipment does not exist
    }
    // Admins with active accounts can listen to any shipment
    if ($user->isAdmin() && $user->is_active) {
        return true;
    }
    // Active customers may listen only to their own shipments
    if ($user->isCustomer() && $user->is_active && (int) $shipment->customer_id === (int) $user->id) {
        return true;
    }
    // Active operators may listen only to shipments assigned to them
    if ($user->isOperator() && $user->is_active && (int) $shipment->operator_id === (int) $user->id) {
        return true;
    }
    return false;
});
// Private channel khusus dashboard Admin CargoTrace.
Broadcast::channel('admin.dashboard', function ($user) {
    return $user->is_active && $user->isAdmin();
});

// Private channel untuk pembaruan berita maritim real-time seluruh role aktif.
Broadcast::channel('maritime.news', function ($user) {
    return (bool) ($user->is_active && ($user->isAdmin() || $user->isOperator() || $user->isCustomer()));
});
