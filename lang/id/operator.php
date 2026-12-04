<?php

return [
    'title' => 'Dasbor Operator',
    'header' => 'Dasbor Operasional Logistik',
    'overview' => 'Ringkasan',
    'assigned_exceptions' => 'Kendala yang Ditugaskan',
    'tracking_updates' => 'Pembaruan Pelacakan Saya',
    'shipments' => 'Pengiriman',

    'hero_label' => 'CARGOTRACE - OPERASIONAL LOGISTIK',
    'welcome' => 'Selamat datang, :name!',
    'description' => 'Selamat datang di pusat operasional CargoTrace. Pantau kendala yang ditugaskan kepada Anda, catat aktivitas pelacakan, dan bantu menjaga ketepatan informasi perjalanan pengiriman.',
    'access_label' => 'AKSES OPERATOR',

    'stats' => [
        'assigned_exceptions' => 'KENDALA YANG DITUGASKAN',
        'open_in_progress' => 'TERBUKA / SEDANG DIPROSES',
        'resolved_exceptions' => 'KENDALA SELESAI',
        'tracking_today' => 'PEMBARUAN PELACAKAN HARI INI',
        'assigned_shipments' => 'PENGIRIMAN DITUGASKAN',
        'active_shipments' => 'PENGIRIMAN AKTIF',
        'delayed_shipments' => 'PENGIRIMAN TERLAMBAT',
        'upcoming_arrivals' => 'KEDATANGAN 48 JAM',
    ],

    'assigned_shipments_section' => [
        'title' => 'Pengiriman Maritim yang Ditugaskan kepada Saya',
        'empty' => 'Belum ada pengiriman yang ditugaskan kepada akun operator Anda.',
        'shipment' => 'No. Pengiriman',
        'customer' => 'Pelanggan',
        'route' => 'Rute Pelabuhan',
        'status' => 'Status',
        'eta' => 'ETA Terbaru',
        'action' => 'Aksi',
        'view' => 'Lihat Detail',
    ],

    'exceptions' => [
        'title' => 'Kendala yang Ditugaskan kepada Saya',
        'empty' => 'Belum ada kendala yang ditugaskan kepada Anda.',
        'exception' => 'Kendala',
        'shipment' => 'Pengiriman',
        'customer' => 'Pelanggan',
        'severity' => 'Tingkat Keparahan',
        'status' => 'Status',
        'detected' => 'Waktu Terdeteksi',
    ],

    'tracking' => [
        'title' => 'Riwayat Pembaruan Pelacakan Saya',
        'empty' => 'Belum ada aktivitas pelacakan yang dicatat oleh akun Anda.',
        'shipment' => 'Pengiriman',
        'event' => 'Peristiwa',
        'status' => 'Status',
        'location' => 'Lokasi',
        'event_time' => 'Waktu Peristiwa',
    ],

    'actions' => [
        'create_shipment' => 'Buat Pengiriman',
        'view_shipments' => 'Lihat Pengiriman',
        'manage_exceptions' => 'Kelola Kendala',
        'view_notifications' => 'Lihat Notifikasi',
    ],
    'map_title' => 'Peta Pengiriman Terkait Tugas Saya',

    'severity' => [
        'low' => 'Rendah',
        'medium' => 'Sedang',
        'high' => 'Tinggi',
        'critical' => 'Kritis',
    ],

    'exception_status' => [
        'open' => 'Terbuka',
        'in_progress' => 'Sedang Diproses',
        'resolved' => 'Selesai',
    ],

    'event_types' => [
        'booking' => 'Pemesanan',
        'pickup' => 'Pengambilan',
        'departure' => 'Keberangkatan',
        'arrival' => 'Kedatangan',
        'delivery' => 'Pengantaran',
        'inspection' => 'Pemeriksaan',
    ],

    'shipment_statuses' => [
        'created' => 'Dibuat',
        'booked' => 'Dipesan',
        'picked_up' => 'Telah Diambil',
        'in_transit' => 'Dalam Perjalanan',
        'arrived' => 'Telah Tiba',
        'delivered' => 'Telah Dikirim',
        'cancelled' => 'Dibatalkan',
    ],
];