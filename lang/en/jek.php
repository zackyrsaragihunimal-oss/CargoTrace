<?php

return [
    'assistant_name' => 'JEK Live Assistant',
    'badge' => 'Operations Assistant',
    'badges' => [
        'admin' => 'Control Assistant',
        'operator' => 'Operations Assistant',
        'customer' => 'Tracking Assistant',
    ],
    'info_mode_badge' => 'Information Mode',
    'toggle_open' => 'Open JEK Assistant',
    'toggle_close' => 'Close',
    'modes' => [
        'summary' => 'Summary',
        'guide' => 'Guide',
        'info' => 'Info Mode',
    ],
    'greetings' => [
        'admin' => 'Hello :name! I am JEK, your CargoTrace control assistant. There are currently :active active shipments and :exceptions open exceptions to monitor.',
        'operator' => 'Hello :name! I am JEK, ready to assist your operations. You have :assigned assigned exceptions (:open still open) and :today tracking updates recorded today.',
        'customer' => 'Hello :name! I am JEK, your CargoTrace tracking assistant. You have :total registered shipments (:active active) and :unread unread notifications.',
    ],
    'info_cards' => [
        'admin' => [
            [
                'title' => 'Official Tracking Status Flow',
                'body' => 'Statuses progress sequentially: Created -> Booked (BOOKING) -> Picked Up (PICKUP) -> In Transit (DEPARTURE) -> Arrived at destination (ARRIVAL) -> Delivered (DELIVERY). INSPECTION can be logged anytime before completion.',
            ],
            [
                'title' => 'Delay & Exception Detection',
                'body' => 'When departure is >= 60 minutes behind schedule, the system automatically recalculates ETA and creates a non-duplicated DEPARTURE_DELAY exception.',
            ],
            [
                'title' => 'Tracking Map Coverage',
                'body' => 'The map renders Indonesian national routes from origin, destination, and recorded tracking events (event-based tracking, not live GPS).',
            ],
        ],
        'operator' => [
            [
                'title' => 'Core Operator Responsibilities',
                'body' => 'Record chronological tracking events on the shipment detail page and resolve shipment exceptions assigned to your account.',
            ],
            [
                'title' => 'Arrival Event Rules',
                'body' => 'An ARRIVAL event at a transit city keeps the shipment In Transit. It transitions to Arrived only when the location matches the destination name or city.',
            ],
            [
                'title' => 'Resolving Exceptions',
                'body' => 'Update assigned exception status to In Progress or Resolved. Resolution notes are mandatory when resolving an exception.',
            ],
        ],
        'customer' => [
            [
                'title' => 'How to Track Your Shipments',
                'body' => 'Open Shipments to view your orders, then click any shipment number to inspect the Indonesia route map, ETA schedule, and event timeline.',
            ],
            [
                'title' => 'Real-Time Notifications',
                'body' => 'Status updates, departure delays, and resolved exceptions are delivered directly to your Notification Center.',
            ],
            [
                'title' => 'Tracking Data Transparency',
                'body' => 'The CargoTrace map displays route progress derived from official operator tracking events (not live GPS telemetry).',
            ],
        ],
    ],
    'quick_questions' => [
        'admin' => [
            'status_flow' => 'What is the official status sequence?',
            'delay_rule' => 'When is a delay exception created?',
            'map_source' => 'Where does the map data come from?',
        ],
        'operator' => [
            'tracking_order' => 'What is the tracking event order?',
            'arrival_rule' => 'Transit vs destination arrival?',
            'resolve_rule' => 'Requirements to resolve an exception?',
        ],
        'customer' => [
            'track_shipment' => 'How do I check my cargo progress?',
            'eta_meaning' => 'What is Latest Estimated Arrival?',
            'map_source' => 'Is this map using live GPS?',
        ],
    ],
    'quick_answers' => [
        'admin' => [
            'status_flow' => 'Official sequence: BOOKING (Booked) -> PICKUP (Picked Up) -> DEPARTURE (In Transit) -> ARRIVAL at destination (Arrived) -> DELIVERY (Delivered). INSPECTION preserves current status.',
            'delay_rule' => 'When DEPARTURE is logged >= 60 minutes after expected departure, ETA is automatically shifted and a DEPARTURE_DELAY exception is opened.',
            'map_source' => 'The Indonesia national map plots origin/destination coordinates and recorded tracking events stored in the CargoTrace database.',
        ],
        'operator' => [
            'tracking_order' => 'Ensure event time is >= the last event, then follow: BOOKING -> PICKUP -> DEPARTURE -> ARRIVAL (destination) -> DELIVERY. INSPECTION may be logged before DELIVERED.',
            'arrival_rule' => 'If the ARRIVAL location does not match destination city/name, status stays In Transit. Once it matches destination, status becomes Arrived.',
            'resolve_rule' => 'You can only update exceptions assigned to you, and resolution notes are required when marking an exception as Resolved.',
        ],
        'customer' => [
            'track_shipment' => 'Open Shipments and click your shipment number to view the Indonesia route map, ETA schedule, cargo items, and activity timeline.',
            'eta_meaning' => 'Latest Estimated Arrival is the updated arrival estimate that automatically adjusts if a departure delay occurs.',
            'map_source' => 'No, it is not live GPS. The map reflects verified progress from official tracking events recorded by CargoTrace operations.',
        ],
    ],
    'quick_links' => [
        'create_shipment' => 'Create Shipment',
        'view_shipments' => 'Shipment List',
        'view_exceptions' => 'Manage Exceptions',
        'view_notifications' => 'Notifications',
    ],
    'prompt_label' => 'Select a quick information topic:',
];
