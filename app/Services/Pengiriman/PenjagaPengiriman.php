<?php

namespace App\Services\Pengiriman;

use App\Models\AntreanPesan;
use App\Models\NomorWhatsapp;
use App\Models\PengaturanAI;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Mesin anti-ban (US12). Dipanggil sebelum setiap pesan keluar dikirim.
 *
 * Urutan pemeriksaan:
 *  1. Guardrail isi: pola spam (isi sama ke banyak penerima, tautan, huruf kapital)
 *     membuat pesan ditahan untuk ditinjau manusia.
 *  2. Jam kirim: di luar jam kerja, pesan ditunda sampai jam mulai berikutnya.
 *  3. Batas per menit, per jam, dan per hari (dengan pemanasan nomor baru):
 *     bila terlampaui, pesan ditunda sampai jendela waktunya terbuka.
 */
class PenjagaPengiriman
{
    public function periksa(AntreanPesan $antrean, NomorWhatsapp $nomor, ?CarbonInterface $sekarang = null): KeputusanKirim
    {
        $sekarang = ($sekarang ?? now())->copy();

        if (!config('antiban.aktif')) {
            return KeputusanKirim::kirim($antrean->skor_risiko ?? 0);
        }

        [$skor, $alasanRisiko] = $this->nilaiRisiko($antrean, $sekarang);

        // Pesan yang sudah ditinjau dan disetujui manusia tidak ditahan lagi.
        $disetujui = $antrean->exists && $antrean->riwayat()
            ->where('status_sebelumnya', 'Ditahan')
            ->where('status_baru', 'Kirim')
            ->exists();

        if (!$disetujui && $skor >= config('antiban.guardrail.ambang_tahan')) {
            return new KeputusanKirim(KeputusanKirim::TAHAN, $alasanRisiko, null, $skor);
        }

        $batas = $this->batasEfektif($nomor, $sekarang);

        $tundaJam = $this->tundaJamKirim($batas, $sekarang);
        if ($tundaJam) {
            return new KeputusanKirim(
                KeputusanKirim::TUNDA,
                'Di luar jam kirim (' . $batas['jam_mulai'] . '-' . $batas['jam_selesai'] . ' WIB).',
                $this->denganJitter($tundaJam),
                $skor
            );
        }

        foreach ([
            ['per_menit', 'menit', 1, $sekarang->copy()->subMinute()],
            ['per_jam', 'jam', 60, $sekarang->copy()->subHour()],
            ['per_hari', 'hari', 1440, $sekarang->copy()->startOfDay()],
        ] as [$kunci, $nama, , $sejak]) {
            $terkirim = AntreanPesan::where('nomor_whatsapp_id', $nomor->id)
                ->where('keputusan', 'Terkirim')
                ->where('terkirim_pada', '>', $sejak)
                ->orderBy('terkirim_pada')
                ->pluck('terkirim_pada');

            if ($terkirim->count() >= $batas[$kunci]) {
                $buka = $this->kapanTerbuka($kunci, $terkirim->all(), $batas[$kunci], $sekarang);

                return new KeputusanKirim(
                    KeputusanKirim::TUNDA,
                    "Batas {$batas[$kunci]} pesan per {$nama} tercapai" . ($batas['tahap'] ? " ({$batas['tahap']})." : '.'),
                    $this->denganJitter($buka),
                    $skor
                );
            }
        }

        return KeputusanKirim::kirim($skor);
    }

    /**
     * Batas yang berlaku untuk nomor ini saat ini.
     *
     * @return array{per_menit:int, per_jam:int, per_hari:int, jam_mulai:string, jam_selesai:string, tahap:?string}
     */
    public function batasEfektif(NomorWhatsapp $nomor, ?CarbonInterface $sekarang = null): array
    {
        $sekarang = $sekarang ?? now();
        $bawaan = config('antiban.bawaan');
        $p = PengaturanAI::where('nomor_whatsapp_id', $nomor->id)->first() ?? PengaturanAI::find(1);

        $batas = [
            'per_menit' => (int) ($p?->batas_per_menit ?: $bawaan['per_menit']),
            'per_jam' => (int) ($p?->batas_per_jam ?: $bawaan['per_jam']),
            'per_hari' => (int) ($p?->batas_pesan_harian ?: $bawaan['per_hari']),
            'jam_mulai' => substr((string) ($p?->jam_mulai ?: $bawaan['jam_mulai']), 0, 5),
            'jam_selesai' => substr((string) ($p?->jam_selesai ?: $bawaan['jam_selesai']), 0, 5),
            'tahap' => null,
        ];

        $umur = $nomor->created_at ? (int) $nomor->created_at->diffInDays($sekarang, true) : PHP_INT_MAX;

        foreach (config('antiban.pemanasan') as $i => $tahap) {
            if ($umur < $tahap['sampai_hari']) {
                foreach (['per_menit', 'per_jam', 'per_hari'] as $k) {
                    $batas[$k] = min($batas[$k], $tahap[$k]);
                }
                $batas['tahap'] = 'pemanasan nomor baru, tahap ' . ($i + 1);
                break;
            }
        }

        return $batas;
    }

    /**
     * Skor 0-100 dan alasannya.
     *
     * @return array{0:int, 1:?string}
     */
    public function nilaiRisiko(AntreanPesan $antrean, CarbonInterface $sekarang): array
    {
        $g = config('antiban.guardrail');
        $isi = (string) $antrean->isi_pesan;
        $skor = 0;
        $alasan = [];

        $penerimaSama = AntreanPesan::where('nomor_whatsapp_id', $antrean->nomor_whatsapp_id)
            ->where('isi_pesan', $isi)
            ->where('id', '!=', $antrean->id ?? 0)
            ->where('created_at', '>', $sekarang->copy()->subHour())
            ->distinct()
            ->count('penerima');

        if ($penerimaSama >= $g['penerima_sama_maks']) {
            $skor += $g['skor_isi_massal'];
            $alasan[] = "isi yang sama sudah dikirim ke {$penerimaSama} penerima lain dalam 1 jam";
        }

        if (preg_match('~https?://|www\.~i', $isi)) {
            $skor += $g['skor_tautan'];
            $alasan[] = 'berisi tautan';
        }

        $huruf = preg_replace('/[^A-Za-z]/', '', $isi);
        if (strlen($huruf) >= 20 && strlen(preg_replace('/[^A-Z]/', '', $huruf)) / strlen($huruf) > 0.6) {
            $skor += $g['skor_huruf_kapital'];
            $alasan[] = 'didominasi huruf kapital';
        }

        if (substr_count($isi, '!') >= 4) {
            $skor += $g['skor_tanda_seru'];
            $alasan[] = 'terlalu banyak tanda seru';
        }

        $skor = min(100, $skor);

        return [$skor, $alasan ? 'Ditahan guardrail: ' . implode('; ', $alasan) . '.' : null];
    }

    /** Waktu jam mulai berikutnya bila sekarang di luar jam kirim; null bila boleh kirim. */
    private function tundaJamKirim(array $batas, CarbonInterface $sekarang): ?CarbonInterface
    {
        [$mh, $mm] = array_map('intval', explode(':', $batas['jam_mulai']));
        [$sh, $sm] = array_map('intval', explode(':', $batas['jam_selesai']));

        $mulai = $sekarang->copy()->setTime($mh, $mm);
        $selesai = $sekarang->copy()->setTime($sh, $sm);

        // Jendela melewati tengah malam (mis. 20:00-06:00).
        $dalam = $mulai <= $selesai
            ? ($sekarang >= $mulai && $sekarang < $selesai)
            : ($sekarang >= $mulai || $sekarang < $selesai);

        if ($dalam) {
            return null;
        }

        return $sekarang < $mulai ? $mulai : $mulai->addDay();
    }

    /** Kapan jendela batas terbuka kembali, dari pesan terkirim yang menahannya. */
    private function kapanTerbuka(string $kunci, array $terkirim, int $batas, CarbonInterface $sekarang): CarbonInterface
    {
        if ($kunci === 'per_hari') {
            return $sekarang->copy()->addDay()->startOfDay();
        }

        $lama = $kunci === 'per_menit' ? 60 : 3600;
        // Pesan ke-(n - batas + 1) dari yang terbaru keluar dari jendela lebih dulu.
        $penentu = Carbon::parse($terkirim[count($terkirim) - $batas]);

        return $penentu->copy()->addSeconds($lama + 1);
    }

    private function denganJitter(CarbonInterface $waktu): CarbonInterface
    {
        [$min, $maks] = config('antiban.jitter_tunda');

        return $waktu->copy()->addSeconds(random_int($min, $maks));
    }
}
