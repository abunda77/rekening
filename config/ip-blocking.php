<?php

return [

    /*
    |--------------------------------------------------------------------------
    | IP Blocking
    |--------------------------------------------------------------------------
    |
    | Middleware BlockIpAddress menolak request dari IP yang terdaftar aktif
    | pada menu Administration > Blocked IPs. Matikan lewat IP_BLOCKING_ENABLED
    | bila daftar blokir perlu diabaikan sementara.
    |
    */

    'enabled' => env('IP_BLOCKING_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Whitelist
    |--------------------------------------------------------------------------
    |
    | Alamat IP yang tidak pernah diblokir, walaupun terdaftar pada tabel
    | blocked_ips. Loopback selalu diizinkan agar akses lokal dan health check
    | tetap berjalan.
    |
    */

    'whitelist' => array_filter(array_map('trim', explode(',', (string) env(
        'IP_BLOCKING_WHITELIST',
        '127.0.0.1,::1',
    )))),

    /*
    |--------------------------------------------------------------------------
    | Candidate Detection
    |--------------------------------------------------------------------------
    |
    | Menu Blocked IPs menampilkan kandidat blokir berdasarkan activity_logs:
    | IP dengan jumlah response 4xx/5xx terbanyak pada rentang waktu tertentu.
    | Kandidat hanya berupa saran, tidak pernah diblokir otomatis.
    |
    */

    'candidate_window_hours' => env('IP_BLOCKING_CANDIDATE_HOURS', 24),

    'candidate_min_failures' => env('IP_BLOCKING_CANDIDATE_MIN_FAILURES', 5),

    'candidate_limit' => env('IP_BLOCKING_CANDIDATE_LIMIT', 10),

];
