<?php

/*
| Mesin anti-ban (US12): pengaman pengiriman untuk jalur WhatsApp tidak resmi.
|
| Batas efektif sebuah nomor = yang terkecil antara nilai di Pengaturan AI dan
| tahap pemanasan (nomor baru dibatasi lebih ketat). Nilai pemanasan di bawah
| ini adalah USULAN AWAL tim, belum disetujui pihak bisnis.
*/
return [

    // false = semua pesan langsung dikirim tanpa pemeriksaan (dipakai di tes lama).
    'aktif' => (bool) env('ANTIBAN_AKTIF', true),

    // Batas bawaan bila Pengaturan AI belum ada.
    'bawaan' => [
        'per_menit' => 8,
        'per_jam' => 120,
        'per_hari' => 500,
        'jam_mulai' => '07:00',
        'jam_selesai' => '21:00',
    ],

    // Pemanasan nomor baru, dihitung dari umur nomor (hari sejak didaftarkan).
    // Tahap diperiksa berurutan; tahap pertama yang umurnya masih di bawah
    // "sampai_hari" berlaku. Setelah tahap terakhir, batas penuh dipakai.
    'pemanasan' => [
        ['sampai_hari' => 7, 'per_menit' => 3, 'per_jam' => 40, 'per_hari' => 150],
        ['sampai_hari' => 14, 'per_menit' => 5, 'per_jam' => 80, 'per_hari' => 300],
    ],

    // Tambahan jeda acak (detik) saat pesan ditunda, agar pesan yang tertahan
    // tidak keluar serentak begitu batas terbuka.
    'jitter_tunda' => [5, 45],

    // Guardrail isi pesan. Skor 0-100; di atas ambang pesan ditahan untuk ditinjau.
    'guardrail' => [
        'ambang_tahan' => 70,
        // Isi sama dikirim ke banyak penerima berbeda dalam 1 jam = pola spam.
        'penerima_sama_maks' => 5,
        'skor_isi_massal' => 70,
        'skor_tautan' => 25,
        'skor_huruf_kapital' => 20,
        'skor_tanda_seru' => 10,
    ],
];
