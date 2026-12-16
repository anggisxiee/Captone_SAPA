<?php

namespace App\Jobs;

use App\Exceptions\GagalKirimPesanException;
use App\Models\AntreanPesan;
use App\Models\InsidenRisiko;
use App\Models\RiwayatAntrean;
use App\Services\Pengiriman\KeputusanKirim;
use App\Services\Pengiriman\PenjagaPengiriman;
use App\Services\WhatsApp\WhatsAppGateway;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Mengirim satu pesan dari antrean_pesan melalui gateway WhatsApp.
 *
 * Sebelum dikirim, pesan diperiksa mesin anti-ban (PenjagaPengiriman):
 * ditahan bila isinya berpola spam, ditunda bila di luar jam kirim atau
 * melewati batas per menit/jam/hari. Kegagalan kirim dicoba ulang hingga
 * maks_percobaan.
 */
class KirimPesanKeluar implements ShouldQueue, ShouldBeUniqueUntilProcessing
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public int $antreanPesanId)
    {
    }

    public function uniqueId(): string
    {
        return (string) $this->antreanPesanId;
    }

    public function handle(WhatsAppGateway $gateway, PenjagaPengiriman $penjaga): void
    {
        $antrean = AntreanPesan::with('nomorWhatsapp')->find($this->antreanPesanId);

        // Hanya pesan yang masih menunggu dikirim. "Ditunda" ikut diproses
        // bila jadwalnya sudah tiba (dibuka kembali oleh job tertunda).
        if (!$antrean || !in_array($antrean->keputusan, ['Kirim', 'Ditunda'], true)) {
            return;
        }

        if ($antrean->keputusan === 'Ditunda' && $antrean->jadwal_kirim?->isFuture()) {
            return;
        }

        $nomor = $antrean->nomorWhatsapp;

        // penerima berisi nomor tujuan (SRS). Baris lama berisi nama tidak bisa dikirim.
        if (!preg_match('/^62\d{8,13}$/', (string) $antrean->penerima)) {
            $this->tandaiGagal($antrean, 'Nomor telepon penerima tidak valid.');

            return;
        }

        if (!$nomor || !$nomor->dapatMenerimaDanMengirim()) {
            $this->gagalSekali($antrean, 'Nomor WhatsApp pengirim tidak tersambung.');

            return;
        }

        $periksa = $penjaga->periksa($antrean, $nomor);

        if (!$periksa->boleh()) {
            $this->terapkanPenundaan($antrean, $periksa);

            return;
        }

        try {
            $gateway->kirim($nomor, $antrean->penerima, $antrean->isi_pesan);
        } catch (GagalKirimPesanException $e) {
            $this->gagalSekali($antrean, $e->getMessage());

            return;
        }

        $sebelumnya = $antrean->keputusan;

        $antrean->update([
            'keputusan' => 'Terkirim',
            'percobaan' => $antrean->percobaan + 1,
            'terkirim_pada' => now(),
            'skor_risiko' => $periksa->skorRisiko,
            'alasan_penahanan' => null,
        ]);

        $nomor->update(['terakhir_aktif_pada' => now()]);
        $antrean->pesanWhatsapp?->update(['status' => 'terkirim']);

        $this->catatRiwayat($antrean, $sebelumnya, 'Terkirim', 'Pesan terkirim melalui gateway.');
    }

    /**
     * Anti-ban: menahan pesan untuk ditinjau, atau menundanya sampai batas terbuka.
     */
    private function terapkanPenundaan(AntreanPesan $antrean, KeputusanKirim $periksa): void
    {
        $sebelumnya = $antrean->keputusan;

        $antrean->update([
            'keputusan' => $periksa->keputusan,
            'alasan_penahanan' => $periksa->alasan,
            'skor_risiko' => $periksa->skorRisiko,
            'jadwal_kirim' => $periksa->tundaHingga ?? $antrean->jadwal_kirim,
        ]);

        $this->catatRiwayat($antrean, $sebelumnya, $periksa->keputusan, $periksa->alasan ?? 'Ditunda oleh mesin anti-ban.');

        if ($periksa->keputusan === KeputusanKirim::TAHAN) {
            InsidenRisiko::create([
                'nomor_whatsapp_id' => $antrean->nomor_whatsapp_id,
                'jenis_insiden' => 'Pesan ditahan guardrail',
                'tingkat_risiko' => 'Tinggi',
                'deskripsi' => "Pesan ke {$antrean->penerima} ditahan untuk ditinjau (skor risiko {$periksa->skorRisiko}). {$periksa->alasan}",
                'status' => 'Terbuka',
                'terjadi_pada' => now(),
            ]);
        }

        if ($periksa->keputusan === KeputusanKirim::TUNDA && $periksa->tundaHingga) {
            self::dispatch($antrean->id)->delay($periksa->tundaHingga);
        }
    }

    /**
     * Mencatat satu kegagalan; mencoba lagi atau menyerah.
     */
    private function gagalSekali(AntreanPesan $antrean, string $alasan): void
    {
        $percobaan = $antrean->percobaan + 1;

        if ($percobaan >= $antrean->maks_percobaan) {
            $antrean->update(['percobaan' => $percobaan]);
            $this->tandaiGagal($antrean, $alasan);

            return;
        }

        $antrean->update([
            'percobaan' => $percobaan,
            'alasan_penahanan' => $alasan,
        ]);

        self::dispatch($antrean->id)->delay(now()->addSeconds(config('whatsapp.jeda_ulang')));
    }

    private function tandaiGagal(AntreanPesan $antrean, string $alasan): void
    {
        $antrean->update([
            'keputusan' => 'Gagal',
            'alasan_penahanan' => $alasan,
        ]);

        $this->catatRiwayat($antrean, 'Kirim', 'Gagal', $alasan);
        $antrean->pesanWhatsapp?->update(['status' => 'gagal']);

        InsidenRisiko::create([
            'nomor_whatsapp_id' => $antrean->nomor_whatsapp_id,
            'jenis_insiden' => 'Pesan gagal terkirim',
            'tingkat_risiko' => 'Sedang',
            'deskripsi' => "Pesan ke {$antrean->penerima} gagal terkirim. {$alasan}",
            'status' => 'Terbuka',
        ]);
    }

    private function catatRiwayat(AntreanPesan $antrean, string $dari, string $ke, string $keterangan): void
    {
        RiwayatAntrean::create([
            'antrean_pesan_id' => $antrean->id,
            'status_sebelumnya' => $dari,
            'status_baru' => $ke,
            'keterangan' => $keterangan,
            'diubah_pada' => now(),
        ]);
    }
}
