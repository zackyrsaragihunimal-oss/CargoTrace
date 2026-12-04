<?php

return [
    'title' => 'Operator Dashboard',
    'header' => 'Logistics Operations Dashboard',
    'overview' => 'Overview',
    'assigned_exceptions' => 'Assigned Exceptions',
    'tracking_updates' => 'My Tracking Updates',
    'shipments' => 'Shipments',

    'hero_label' => 'CARGOTRACE - LOGISTICS OPERATIONS',
    'welcome' => 'Welcome, :name!',
    'description' => 'Welcome to the CargoTrace operations center. Monitor your assigned exceptions, record tracking activities, and help maintain accurate shipment journey information.',
    'access_label' => 'OPERATOR ACCESS',

    'stats' => [
        'assigned_exceptions' => 'ASSIGNED EXCEPTIONS',
        'open_in_progress' => 'OPEN / IN PROGRESS',
        'resolved_exceptions' => 'RESOLVED EXCEPTIONS',
        'tracking_today' => 'TRACKING UPDATES TODAY',
        'assigned_shipments' => 'ASSIGNED SHIPMENTS',
        'active_shipments' => 'ACTIVE SHIPMENTS',
        'delayed_shipments' => 'DELAYED SHIPMENTS',
        'upcoming_arrivals' => '48H ARRIVALS',
    ],

    'assigned_shipments_section' => [
        'title' => 'My Assigned Maritime Shipments',
        'empty' => 'No shipments have been assigned to your operator account yet.',
        'shipment' => 'Shipment No.',
        'customer' => 'Customer',
        'route' => 'Port Route',
        'status' => 'Status',
        'eta' => 'Latest ETA',
        'action' => 'Action',
        'view' => 'View Details',
    ],

    'exceptions' => [
        'title' => 'My Assigned Exceptions',
        'empty' => 'There are no exceptions assigned to you yet.',
        'exception' => 'Exception',
        'shipment' => 'Shipment',
        'customer' => 'Customer',
        'severity' => 'Severity',
        'status' => 'Status',
        'detected' => 'Detected',
    ],

    'tracking' => [
        'title' => 'My Recent Tracking Updates',
        'empty' => 'No tracking events have been recorded by your account yet.',
        'shipment' => 'Shipment',
        'event' => 'Event',
        'status' => 'Status',
        'location' => 'Location',
        'event_time' => 'Event Time',
    ],

    'actions' => [
        'create_shipment' => 'Create Shipment',
        'view_shipments' => 'View Shipments',
        'manage_exceptions' => 'Manage Exceptions',
        'view_notifications' => 'View Notifications',
    ],
    'map_title' => 'Shipping Map for My Operations',

    'severity' => [
        'low' => 'Low',
        'medium' => 'Medium',
        'high' => 'High',
        'critical' => 'Critical',
    ],

    'exception_status' => [
        'open' => 'Open',
        'in_progress' => 'In Progress',
        'resolved' => 'Resolved',
    ],

    'event_types' => [
        'booking' => 'Booking',
        'pickup' => 'Pickup',
        'departure' => 'Departure',
        'arrival' => 'Arrival',
        'delivery' => 'Delivery',
        'inspection' => 'Inspection',
    ],

    'shipment_statuses' => [
        'created' => 'Created',
        'booked' => 'Booked',
        'picked_up' => 'Picked Up',
        'in_transit' => 'In Transit',
        'arrived' => 'Arrived',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ],
];