<?php
/**
 * Application Configuration
 * Sistem Permohonan Program PGB Berkarya
 */

declare(strict_types=1);

return [
    'name'          => 'Sistem Permohonan Program PGB Berkarya',
    'short_name'    => 'PGB Berkarya',
    'version'       => '1.0.0',
    'timezone'      => 'Asia/Kuala_Lumpur',
    'locale'        => 'ms_MY',

    // Base URL - set manually for correct redirects
    'base_url'      => 'http://localhost/pgb-berkarya',

    // Upload settings
    'upload' => [
        'max_size'      => 10 * 1024 * 1024, // 10MB
        'allowed_types' => [
            'document'  => ['pdf', 'doc', 'docx'],
            'image'     => ['jpg', 'jpeg', 'png'],
            'poster'    => ['pdf', 'jpg', 'jpeg', 'png'],
            'sijil'     => ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'],
        ],
        'path'          => __DIR__ . '/../uploads/',
    ],

    // Session settings (untuk portal sekolah)
    'session' => [
        'name'      => 'pgb_sekolah_session',
        'lifetime'  => 7200, // 2 hours
    ],

    // PPD session settings (untuk portal PPD)
    'ppd_session' => [
        'name'      => 'pgb_ppd_session',
        'lifetime'  => 7200, // 2 hours
    ],

    // JPN session settings (untuk portal JPN)
    'jpn_session' => [
        'name'      => 'pgb_jpn_session',
        'lifetime'  => 7200, // 2 hours
    ],

    // Default password for new users
    'default_password' => '123456',

    // User levels
    'user_levels' => [
        'sekolah'   => 10,
        'ppd'       => 50,
        'jpn'       => 80,
        'admin'     => 100,
    ],

    // Status permohonan
    'status_permohonan' => [
        0 => ['label' => 'Draf', 'class' => 'secondary', 'icon' => 'file-earmark'],
        1 => ['label' => 'Dihantar', 'class' => 'primary', 'icon' => 'send'],
        2 => ['label' => 'Dalam Semakan PPD', 'class' => 'info', 'icon' => 'hourglass-split'],
        3 => ['label' => 'Diluluskan PPD', 'class' => 'success', 'icon' => 'check-circle'],
        4 => ['label' => 'Ditolak PPD', 'class' => 'danger', 'icon' => 'x-circle'],
        5 => ['label' => 'Dalam Semakan JPN', 'class' => 'info', 'icon' => 'hourglass-split'],
        6 => ['label' => 'Diluluskan JPN', 'class' => 'success', 'icon' => 'check-circle'],
        7 => ['label' => 'Ditolak JPN', 'class' => 'danger', 'icon' => 'x-circle'],
        8 => ['label' => 'Surat Dikeluarkan', 'class' => 'success', 'icon' => 'envelope-paper'],
        9 => ['label' => 'Selesai', 'class' => 'dark', 'icon' => 'check-all'],
    ],

    // Peringkat program
    'peringkat' => [
        'daerah' => 'Peringkat Daerah',
        'negeri' => 'Peringkat Negeri',
    ],

    // Kaedah program
    'kaedah' => [
        'bersemuka'     => 'Bersemuka',
        'dalam_talian'  => 'Dalam Talian',
        'hibrid'        => 'Hibrid',
    ],

    // Kategori sekolah peserta
    'kategori_sekolah' => [
        'sk'    => 'Sekolah Kebangsaan',
        'sm'    => 'Sekolah Menengah',
        'sjkc'  => 'Sekolah Jenis Kebangsaan Cina',
        'sjkt'  => 'Sekolah Jenis Kebangsaan Tamil',
    ],

    // PPD di Johor
    'ppd_johor' => [
        'PPD BATU PAHAT',
        'PPD JOHOR BAHRU',
        'PPD KLUANG',
        'PPD KOTA TINGGI',
        'PPD KULAI',
        'PPD MERSING',
        'PPD MUAR',
        'PPD PASIR GUDANG',
        'PPD PONTIAN',
        'PPD SEGAMAT',
        'PPD TANGKAK',
    ],

    // Alias untuk ppd_list
    'ppd_list' => [
        'PPD BATU PAHAT',
        'PPD JOHOR BAHRU',
        'PPD KLUANG',
        'PPD KOTA TINGGI',
        'PPD KULAI',
        'PPD MERSING',
        'PPD MUAR',
        'PPD PASIR GUDANG',
        'PPD PONTIAN',
        'PPD SEGAMAT',
        'PPD TANGKAK',
    ],
];
