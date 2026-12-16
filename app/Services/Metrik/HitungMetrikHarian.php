<?php

namespace App\Services\Metrik;

use App\Models\AktivitasProspek;
use App\Models\MetrikHarian;
use App\Models\NomorWhatsapp;
use App\Models\Percakapan;
use App\Models\PesanWhatsapp;
use App\Models\Prospek;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Mengisi metrik_harian (US13) dari data mentah: pesan, percakapan, dan prospek.
 * Idempoten: menghitung ulang satu nomor pada satu tanggal selalu menghasilkan
 * baris yang sama, jadi aman dijalankan berulang (jadwal tiap jam).
 */
class HitungMetrikHarian
{
    /** Hitung semua nomor untuk satu tanggal. */
    public function untukTanggal(CarbonInterface $tanggal): int
    {
        $jumlah = 0;

        foreach (NomorWhatsapp::pluck('id') as $id) {
            $this->hitung((int) $id, $tanggal);
            $jumlah++;
        }

        return $jumlah;
    }

    /** Hitung ulang N hari terakhir (termasuk hari ini). */
    public function untukRentang(int $hari): int
    {
        $total = 0;

        for ($i = $hari - 1; $i >= 0; $i--) {
            $total += $this->untukTanggal(now()->subDays($i));
        }

        return $total;
    }

    public function hitung(int $nomorId, CarbonInterface $tanggal): MetrikHarian
    {
        $awal = Carbon::instance($tanggal)->startOfDay();
        $akhir = $awal->copy()->endOfDay();

        $pesan = PesanWhatsapp::query()
            ->whereHas('percakapan', fn ($q) => $q->where('nomor_whatsapp_id', $nomorId))
            ->whereBetween('created_at', [$awal, $akhir]);

        $masuk = (clone $pesan)->where('arah', 'masuk')->count();
        $keluar = (clone $pesan)->where('arah', 'keluar')->where('status', 'terkirim')->count();
        $ai = (clone $pesan)->where('arah', 'keluar')->where('status', 'terkirim')->where('jenis_pengirim', 'ai')->count();
        $manusia = (clone $pesan)->where('arah', 'keluar')->where('status', 'terkirim')->where('jenis_pengirim', 'agen')->count();

        // Percakapan yang menerima pesan hari itu dan belum mendapat balasan sampai akhir hari.
        $belumDibalas = Percakapan::where('nomor_whatsapp_id', $nomorId)
            ->whereHas('pesan', fn ($q) => $q->where('arah', 'masuk')->whereBetween('created_at', [$awal, $akhir]))
            ->get()
            ->filter(function (Percakapan $p) use ($awal, $akhir) {
                $terakhirMasuk = $p->pesan()->where('arah', 'masuk')->where('created_at', '<=', $akhir)->max('created_at');

                return !$p->pesan()->where('arah', 'keluar')->where('status', 'terkirim')->where('created_at', '>', $terakhirMasuk)->where('created_at', '<=', $akhir)->exists();
            })->count();

        // Waktu balas pertama dari percakapan yang pesan pertamanya masuk hari itu.
        $waktuBalas = Percakapan::where('nomor_whatsapp_id', $nomorId)
            ->whereNotNull('waktu_balas_pertama')
            ->whereHas('pesan', fn ($q) => $q->where('arah', 'masuk')->whereBetween('created_at', [$awal, $akhir]))
            ->whereDoesntHave('pesan', fn ($q) => $q->where('arah', 'masuk')->where('created_at', '<', $awal))
            ->avg('waktu_balas_pertama');

        $prospekBaru = Prospek::whereBetween('created_at', [$awal, $akhir])
            ->whereHas('kontak.percakapan', fn ($q) => $q->where('nomor_whatsapp_id', $nomorId))
            ->count();

        $konversi = AktivitasProspek::where('jenis', 'perubahan_tahap')
            ->where('catatan', 'like', '% → Daftar.%')
            ->whereBetween('waktu', [$awal, $akhir])
            ->whereHas('prospek.kontak.percakapan', fn ($q) => $q->where('nomor_whatsapp_id', $nomorId))
            ->count();

        return MetrikHarian::updateOrCreate(
            ['nomor_whatsapp_id' => $nomorId, 'tanggal' => $awal->toDateString()],
            [
                'pesan_masuk' => $masuk,
                'pesan_keluar' => $keluar,
                'balasan_ai' => $ai,
                'balasan_manusia' => $manusia,
                'belum_dibalas' => $belumDibalas,
                'rata_waktu_balas' => (int) round((float) $waktuBalas),
                'prospek_baru' => $prospekBaru,
                'konversi' => $konversi,
            ]
        );
    }
}
