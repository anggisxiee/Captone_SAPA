<?php

namespace Tests\Feature;

use App\Jobs\KirimPesanKeluar;
use App\Models\AntreanPesan;
use App\Models\NomorWhatsapp;
use App\Models\PengaturanAI;
use App\Services\Pengiriman\PenjagaPengiriman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

/** US12: mesin anti-ban (jam kirim, batas 3 lapis, pemanasan, guardrail). */
class AntiBanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['antiban.aktif' => true]);
        Carbon::setTestNow('2026-12-16 10:00:00'); // Rabu, di dalam jam kirim
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function nomor(int $umurHari = 60): NomorWhatsapp
    {
        $n = NomorWhatsapp::create(['label' => 'Admisi', 'nomor' => '6281200000001', 'status_sesi' => 'Tersambung']);
        $n->forceFill(['created_at' => now()->subDays($umurHari)])->save();

        return $n;
    }

    private function antrean(NomorWhatsapp $n, string $isi = 'Halo, jadwal kelas sudah kami kirim ya.', string $tujuan = '6285711110001'): AntreanPesan
    {
        return AntreanPesan::create([
            'nomor_whatsapp_id' => $n->id, 'pengirim' => $n->label, 'penerima' => $tujuan,
            'isi_pesan' => $isi, 'keputusan' => 'Kirim', 'maks_percobaan' => 3, 'jadwal_kirim' => now(),
        ]);
    }

    private function sudahTerkirim(NomorWhatsapp $n, int $jumlah, $waktu): void
    {
        for ($i = 0; $i < $jumlah; $i++) {
            AntreanPesan::create([
                'nomor_whatsapp_id' => $n->id, 'pengirim' => 'x', 'penerima' => '62857' . str_pad((string) $i, 8, '0', STR_PAD_LEFT),
                'isi_pesan' => "pesan {$i}", 'keputusan' => 'Terkirim', 'maks_percobaan' => 3,
                'jadwal_kirim' => $waktu, 'terkirim_pada' => $waktu,
            ]);
        }
    }

    private function periksa(AntreanPesan $a)
    {
        return app(PenjagaPengiriman::class)->periksa($a, $a->nomorWhatsapp);
    }

    public function test_pesan_biasa_di_jam_kerja_boleh_dikirim(): void
    {
        $a = $this->antrean($this->nomor());

        $this->assertTrue($this->periksa($a)->boleh());
    }

    public function test_di_luar_jam_kirim_pesan_ditunda_sampai_jam_mulai_berikutnya(): void
    {
        Carbon::setTestNow('2026-12-16 22:30:00');
        $a = $this->antrean($this->nomor());

        $h = $this->periksa($a);

        $this->assertSame('Ditunda', $h->keputusan);
        $this->assertStringContainsString('jam kirim', $h->alasan);
        $this->assertTrue($h->tundaHingga->gte(Carbon::parse('2026-12-17 07:00:00')));
        $this->assertTrue($h->tundaHingga->lt(Carbon::parse('2026-12-17 07:01:00')));
    }

    public function test_dini_hari_ditunda_ke_jam_mulai_hari_yang_sama(): void
    {
        Carbon::setTestNow('2026-12-16 03:00:00');

        $h = $this->periksa($this->antrean($this->nomor()));

        $this->assertSame('Ditunda', $h->keputusan);
        $this->assertSame('2026-12-16', $h->tundaHingga->toDateString());
    }

    public function test_batas_per_menit_menunda_pesan(): void
    {
        $n = $this->nomor();
        $this->sudahTerkirim($n, 8, now()->subSeconds(20));

        $h = $this->periksa($this->antrean($n));

        $this->assertSame('Ditunda', $h->keputusan);
        $this->assertStringContainsString('per menit', $h->alasan);
        // Terbuka sekitar 61 detik sesudah pesan tertua keluar (-20 dtk), ditambah jitter.
        $this->assertTrue($h->tundaHingga->gt(now()));
        $this->assertTrue($h->tundaHingga->lt(now()->addSeconds(120)));
    }

    public function test_batas_per_jam_dan_per_hari(): void
    {
        $n = $this->nomor();
        $this->sudahTerkirim($n, 120, now()->subMinutes(30));
        $h = $this->periksa($this->antrean($n));
        $this->assertStringContainsString('per jam', $h->alasan);

        AntreanPesan::query()->delete();
        $this->sudahTerkirim($n, 500, now()->subHours(5));
        $h = $this->periksa($this->antrean($n));
        $this->assertStringContainsString('per hari', $h->alasan);
        $this->assertSame('2026-12-17', $h->tundaHingga->toDateString());
    }

    public function test_batas_diambil_dari_pengaturan_ai(): void
    {
        $n = $this->nomor();
        PengaturanAI::create(['batas_per_menit' => 2, 'batas_per_jam' => 5, 'batas_pesan_harian' => 9, 'jam_mulai' => '07:00', 'jam_selesai' => '21:00']);
        $this->sudahTerkirim($n, 2, now()->subSeconds(10));

        $this->assertStringContainsString('2 pesan per menit', $this->periksa($this->antrean($n))->alasan);
    }

    public function test_nomor_baru_dibatasi_lebih_ketat_lalu_dilonggarkan(): void
    {
        $baru = $this->nomor(2);
        $batas = app(PenjagaPengiriman::class)->batasEfektif($baru);
        $this->assertSame([3, 40, 150], [$batas['per_menit'], $batas['per_jam'], $batas['per_hari']]);
        $this->assertStringContainsString('tahap 1', $batas['tahap']);

        $baru->forceFill(['created_at' => now()->subDays(10)])->save();
        $this->assertSame(80, app(PenjagaPengiriman::class)->batasEfektif($baru->fresh())['per_jam']);

        $baru->forceFill(['created_at' => now()->subDays(30)])->save();
        $penuh = app(PenjagaPengiriman::class)->batasEfektif($baru->fresh());
        $this->assertNull($penuh['tahap']);
        $this->assertSame(120, $penuh['per_jam']);
    }

    public function test_isi_sama_ke_banyak_penerima_ditahan(): void
    {
        $n = $this->nomor();
        for ($i = 1; $i <= 5; $i++) {
            $this->antrean($n, 'Promo diskon 50% hari ini saja!', "628571111000{$i}");
        }

        $h = $this->periksa($this->antrean($n, 'Promo diskon 50% hari ini saja!', '6285711119999'));

        $this->assertSame('Ditahan', $h->keputusan);
        $this->assertGreaterThanOrEqual(70, $h->skorRisiko);
        $this->assertStringContainsString('penerima lain', $h->alasan);
    }

    public function test_pesan_ditahan_membuat_insiden_di_pusat_risiko(): void
    {
        $n = $this->nomor();
        for ($i = 1; $i <= 5; $i++) {
            $this->antrean($n, 'Daftar sekarang juga!!!!', "628571111000{$i}");
        }
        $a = $this->antrean($n, 'Daftar sekarang juga!!!!', '6285711119999');

        KirimPesanKeluar::dispatchSync($a->id);

        $this->assertSame('Ditahan', $a->fresh()->keputusan);
        $this->assertDatabaseHas('insiden_risiko', ['nomor_whatsapp_id' => $n->id, 'jenis_insiden' => 'Pesan ditahan guardrail', 'status' => 'Terbuka']);
    }

    public function test_tautan_saja_tidak_cukup_untuk_menahan(): void
    {
        $h = $this->periksa($this->antrean($this->nomor(), 'Brosur lengkap ada di https://asentra.example/brosur'));

        $this->assertTrue($h->boleh());
        $this->assertSame(25, $h->skorRisiko);
    }

    public function test_pesan_ditahan_yang_disetujui_manusia_tidak_ditahan_lagi(): void
    {
        $n = $this->nomor();
        for ($i = 1; $i <= 5; $i++) {
            $this->antrean($n, 'Info pendaftaran gelombang 2 dibuka.', "628571111000{$i}");
        }
        $a = $this->antrean($n, 'Info pendaftaran gelombang 2 dibuka.', '6285711119999');
        $this->assertSame('Ditahan', $this->periksa($a)->keputusan);

        $a->riwayat()->create(['status_sebelumnya' => 'Ditahan', 'status_baru' => 'Kirim', 'keterangan' => 'Disetujui', 'diubah_pada' => now()]);

        $this->assertTrue($this->periksa($a)->boleh());
    }

    public function test_job_menunda_dan_menjadwalkan_ulang(): void
    {
        Bus::fake([KirimPesanKeluar::class]);
        Carbon::setTestNow('2026-12-16 23:00:00');
        $a = $this->antrean($this->nomor());

        (new KirimPesanKeluar($a->id))->handle(app(\App\Services\WhatsApp\WhatsAppGateway::class), app(PenjagaPengiriman::class));

        $a->refresh();
        $this->assertSame('Ditunda', $a->keputusan);
        $this->assertTrue($a->jadwal_kirim->gte(Carbon::parse('2026-12-17 07:00:00')));
        $this->assertDatabaseHas('riwayat_antrean', ['antrean_pesan_id' => $a->id, 'status_baru' => 'Ditunda']);
        Bus::assertDispatched(KirimPesanKeluar::class);
    }

    public function test_job_mengirim_pesan_tertunda_setelah_jadwalnya_tiba(): void
    {
        $n = $this->nomor();
        $a = $this->antrean($n);
        $a->update(['keputusan' => 'Ditunda', 'jadwal_kirim' => now()->subMinute()]);

        KirimPesanKeluar::dispatchSync($a->id);

        $this->assertSame('Terkirim', $a->fresh()->keputusan);
    }

    public function test_job_tidak_mengirim_pesan_tertunda_sebelum_jadwal(): void
    {
        $a = $this->antrean($this->nomor());
        $a->update(['keputusan' => 'Ditunda', 'jadwal_kirim' => now()->addHour()]);

        KirimPesanKeluar::dispatchSync($a->id);

        $this->assertSame('Ditunda', $a->fresh()->keputusan);
    }

    public function test_mesin_dapat_dimatikan_lewat_konfigurasi(): void
    {
        config(['antiban.aktif' => false]);
        Carbon::setTestNow('2026-12-16 23:00:00');

        $this->assertTrue($this->periksa($this->antrean($this->nomor()))->boleh());
    }
}
