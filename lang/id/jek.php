<?php

return [
    'assistant_name' => 'JEK Live Assistant',
    'badge' => 'Asisten Operasional',
    'badges' => [
        'admin' => 'Asisten Kendali',
        'operator' => 'Asisten Operasional',
        'customer' => 'Asisten Pelacakan',
    ],
    'info_mode_badge' => 'Mode Informasi',
    'toggle_open' => 'Buka JEK Assistant',
    'toggle_close' => 'Tutup',
    'modes' => [
        'summary' => 'Ringkasan',
        'guide' => 'Panduan',
        'info' => 'Mode Informasi',
    ],
    'greetings' => [
        'admin' => 'Halo :name! Saya JEK, asisten kendali CargoTrace. Saat ini ada :active pengiriman aktif dan :exceptions kendala terbuka yang perlu dipantau.',
        'operator' => 'Halo :name! Saya JEK, siap mendampingi tugas operasional Anda. Ada :assigned kendala yang ditugaskan kepada Anda (:open masih terbuka) dan :today pembaruan pelacakan hari ini.',
        'customer' => 'Halo :name! Saya JEK, asisten pelacakan CargoTrace Anda. Anda memiliki :total pengiriman terdaftar (:active aktif) dan :unread notifikasi belum dibaca.',
    ],
    'info_cards' => [
        'admin' => [
            [
                'title' => 'Alur Status Pelacakan Resmi',
                'body' => 'Status bergerak berurutan: Dibuat -> Dipesan (BOOKING) -> Dijemput (PICKUP) -> Dalam Perjalanan (DEPARTURE) -> Tiba di Tujuan (ARRIVAL) -> Terkirim (DELIVERY). Event INSPECTION dapat dicatat kapan saja sebelum selesai.',
            ],
            [
                'title' => 'Deteksi Keterlambatan & Kendala',
                'body' => 'Jika keberangkatan terlambat >= 60 menit dari jadwal, sistem otomatis memperbarui ETA dan membuat kendala DEPARTURE_DELAY tanpa duplikasi.',
            ],
            [
                'title' => 'Cakupan Peta Pelacakan',
                'body' => 'Peta menampilkan rute nasional Indonesia berdasarkan lokasi asal, tujuan, dan event tracking yang tercatat (bukan pelacakan GPS langsung).',
            ],
        ],
        'operator' => [
            [
                'title' => 'Tugas Utama Operator',
                'body' => 'Catat event pelacakan sesuai urutan logistik pada halaman detail pengiriman, lalu tangani kendala yang ditugaskan kepada akun Anda.',
            ],
            [
                'title' => 'Aturan Event Kedatangan',
                'body' => 'Event ARRIVAL di kota transit mempertahankan status Dalam Perjalanan. Status berubah menjadi Telah Tiba hanya saat lokasi cocok dengan kota atau nama tujuan.',
            ],
            [
                'title' => 'Penyelesaian Kendala',
                'body' => 'Ubah status kendala menjadi Sedang Ditangani atau Selesai. Catatan penyelesaian wajib diisi ketika kendala diselesaikan.',
            ],
        ],
        'customer' => [
            [
                'title' => 'Cara Memantau Pengiriman',
                'body' => 'Buka menu Pengiriman untuk melihat daftar kiriman Anda, klik nomor pengiriman untuk melihat peta rute Indonesia, jadwal ETA, dan riwayat event.',
            ],
            [
                'title' => 'Notifikasi Real-Time',
                'body' => 'Setiap perubahan status, keterlambatan keberangkatan, atau penyelesaian kendala akan otomatis muncul di Pusat Notifikasi.',
            ],
            [
                'title' => 'Transparansi Data Pelacakan',
                'body' => 'Peta rute CargoTrace menggunakan data lokasi asal, tujuan, dan riwayat event tracking resmi dari operator (bukan sinyal GPS langsung).',
            ],
        ],
    ],
    'quick_questions' => [
        'admin' => [
            'status_flow' => 'Bagaimana urutan status pengiriman?',
            'delay_rule' => 'Kapan kendala keterlambatan dibuat?',
            'map_source' => 'Dari mana data peta berasal?',
        ],
        'operator' => [
            'tracking_order' => 'Urutan input event tracking?',
            'arrival_rule' => 'Beda transit vs tiba di tujuan?',
            'resolve_rule' => 'Syarat menyelesaikan kendala?',
        ],
        'customer' => [
            'track_shipment' => 'Cara cek progres barang saya?',
            'eta_meaning' => 'Apa arti Estimasi Kedatangan Terbaru?',
            'map_source' => 'Apakah peta ini GPS langsung?',
        ],
    ],
    'quick_answers' => [
        'admin' => [
            'status_flow' => 'Urutan resmi CargoTrace: BOOKING (Booked) -> PICKUP (Picked Up) -> DEPARTURE (In Transit) -> ARRIVAL di tujuan (Arrived) -> DELIVERY (Delivered). INSPECTION menjaga status saat ini.',
            'delay_rule' => 'Saat event DEPARTURE dicatat >= 60 menit setelah jadwal keberangkatan, sistem otomatis menggeser ETA dan membuka exception DEPARTURE_DELAY.',
            'map_source' => 'Peta nasional Indonesia menggunakan koordinat lokasi asal/tujuan serta riwayat tracking event yang tersimpan di database CargoTrace.',
        ],
        'operator' => [
            'tracking_order' => 'Pastikan waktu event >= event terakhir, lalu ikuti alur: BOOKING -> PICKUP -> DEPARTURE -> ARRIVAL (tujuan) -> DELIVERY. INSPECTION boleh disisipkan sebelum DELIVERED.',
            'arrival_rule' => 'Jika nama lokasi ARRIVAL bukan nama/kota tujuan, status tetap Dalam Perjalanan (transit). Jika cocok dengan tujuan, status menjadi Telah Tiba.',
            'resolve_rule' => 'Anda hanya bisa memperbarui kendala yang ditugaskan kepada Anda, dan wajib mengisi catatan penyelesaian saat memilih status Selesai.',
        ],
        'customer' => [
            'track_shipment' => 'Klik menu Pengiriman lalu pilih nomor pengiriman Anda untuk melihat peta rute Indonesia, jadwal ETA, daftar barang, dan lini masa aktivitas.',
            'eta_meaning' => 'Estimasi Kedatangan Terbaru adalah perkiraan waktu tiba yang otomatis disesuaikan jika terjadi keterlambatan keberangkatan.',
            'map_source' => 'Bukan GPS langsung. Peta menampilkan posisi progres berdasarkan event pelacakan resmi yang dicatat tim operasional CargoTrace.',
        ],
    ],
    'quick_links' => [
        'create_shipment' => 'Buat Pengiriman',
        'view_shipments' => 'Daftar Pengiriman',
        'view_exceptions' => 'Kelola Kendala',
        'view_notifications' => 'Notifikasi',
    ],
    'prompt_label' => 'Pilih topik informasi cepat:',
];
