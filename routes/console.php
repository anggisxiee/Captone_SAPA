<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Memproses antrean keluar yang masih berkeputusan "Kirim" atau "Ditunda" yang jadwalnya tiba (misalnya
| karena queue worker sempat mati). Job bersifat unik per pesan,
| sehingga aman dijalankan berulang.
*/
Artisan::command('antrean:proses', function () {
    $ids = \App\Models\AntreanPesan::whereIn('keputusan', ['Kirim', 'Ditunda'])
        ->where(fn ($q) => $q->whereNull('jadwal_kirim')->orWhere('jadwal_kirim', '<=', now()))
        ->pluck('id');

    $ids->each(fn ($id) => \App\Jobs\KirimPesanKeluar::dispatch($id));

    $this->info("{$ids->count()} pesan dijadwalkan untuk dikirim.");
})->purpose('Kirim pesan keluar yang masih menunggu di antrean');

\Illuminate\Support\Facades\Schedule::command('antrean:proses')->everyMinute();

/*
| Metrik harian untuk dasbor (US13). Dihitung ulang 3 hari terakhir supaya
| pesan yang terlambat tercatat (mis. balasan setelah tengah malam) ikut terhitung.
*/
Artisan::command('metrik:hitung {--hari=3 : Jumlah hari terakhir yang dihitung ulang}', function () {
    $hari = max(1, min(365, (int) $this->option('hari')));
    $baris = app(\App\Services\Metrik\HitungMetrikHarian::class)->untukRentang($hari);

    $this->info("Metrik {$hari} hari terakhir dihitung ulang ({$baris} baris nomor-hari).");
})->purpose('Hitung ulang metrik harian dasbor');

\Illuminate\Support\Facades\Schedule::command('metrik:hitung --hari=1')->hourly();
\Illuminate\Support\Facades\Schedule::command('metrik:hitung --hari=3')->dailyAt('00:10');
