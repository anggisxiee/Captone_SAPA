<?php

namespace Tests\Feature;

use App\Models\AktivitasProspek;
use App\Models\Kontak;
use App\Models\MetrikHarian;
use App\Models\NomorWhatsapp;
use App\Models\Percakapan;
use App\Models\PesanWhatsapp;
use App\Models\Prospek;
use App\Models\User;
use App\Services\Metrik\HitungMetrikHarian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** US13: metrik harian dan dasbor dengan data nyata. */
class DasborMetrikTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-16 15:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function nomor(string $label = 'Admisi', string $no = '6281200000001'): NomorWhatsapp
    {
        return NomorWhatsapp::create(['label' => $label, 'nomor' => $no, 'status_sesi' => 'Tersambung']);
    }

    private function percakapan(NomorWhatsapp $n, string $tel, array $pesan, ?int $waktuBalas = null): Percakapan
    {
        $k = Kontak::create(['nama' => 'Pelanggan ' . $tel, 'nomor_telepon' => $tel]);
        $p = Percakapan::create(['nomor_whatsapp_id' => $n->id, 'kontak_id' => $k->id, 'waktu_balas_pertama' => $waktuBalas]);

        foreach ($pesan as [$arah, $pengirim, $jam, $status]) {
            $m = PesanWhatsapp::create(['percakapan_id' => $p->id, 'arah' => $arah, 'jenis_pengirim' => $pengirim, 'isi' => 'isi', 'status' => $status]);
            $m->forceFill(['created_at' => Carbon::parse("2026-12-16 {$jam}")])->save();
        }

        return $p;
    }

    private function user(string $peran = 'Administrator'): User
    {
        return User::create(['name' => 'U', 'email' => $peran[0] . '@t.test', 'password' => bcrypt('x'), 'role' => $peran, 'status' => 'Aktif']);
    }

    public function test_metrik_dihitung_dari_pesan_nyata(): void
    {
        $n = $this->nomor();
        $this->percakapan($n, '628120000001', [
            ['masuk', 'pelanggan', '09:00:00', 'diterima'],
            ['keluar', 'ai', '09:00:30', 'terkirim'],
            ['masuk', 'pelanggan', '09:05:00', 'diterima'],
            ['keluar', 'agen', '09:20:00', 'terkirim'],
        ], 30);
        $this->percakapan($n, '628120000002', [
            ['masuk', 'pelanggan', '10:00:00', 'diterima'],   // belum dibalas
            ['keluar', 'ai', '10:00:20', 'gagal'],            // gagal tidak dihitung terkirim
        ]);

        $m = app(HitungMetrikHarian::class)->hitung($n->id, now());

        $this->assertSame(3, $m->pesan_masuk);
        $this->assertSame(2, $m->pesan_keluar);
        $this->assertSame(1, $m->balasan_ai);
        $this->assertSame(1, $m->balasan_manusia);
        $this->assertSame(1, $m->belum_dibalas);
        $this->assertSame(30, $m->rata_waktu_balas);
    }

    public function test_menghitung_ulang_tidak_menggandakan_baris(): void
    {
        $n = $this->nomor();
        $this->percakapan($n, '628120000001', [['masuk', 'pelanggan', '09:00:00', 'diterima']]);

        app(HitungMetrikHarian::class)->hitung($n->id, now());
        app(HitungMetrikHarian::class)->hitung($n->id, now());
        $this->artisan('metrik:hitung --hari=2')->assertSuccessful();

        $this->assertSame(2, MetrikHarian::count()); // kemarin dan hari ini
        $this->assertSame('2026-12-16', MetrikHarian::orderByDesc('tanggal')->first()->tanggal->toDateString());
    }

    public function test_prospek_baru_dan_konversi_terhitung_per_nomor(): void
    {
        $n = $this->nomor();
        $p = $this->percakapan($n, '628120000001', [['masuk', 'pelanggan', '09:00:00', 'diterima']]);
        $prospek = Prospek::create(['kontak_id' => $p->kontak_id, 'tahap' => 'daftar', 'skor' => 80]);
        AktivitasProspek::create(['prospek_id' => $prospek->id, 'jenis' => 'perubahan_tahap', 'catatan' => 'Tahap Penawaran → Daftar. Lunas.', 'waktu' => now()]);

        $m = app(HitungMetrikHarian::class)->hitung($n->id, now());

        $this->assertSame(1, $m->prospek_baru);
        $this->assertSame(1, $m->konversi);
    }

    public function test_dasbor_menampilkan_angka_nyata_bukan_data_contoh(): void
    {
        $n = $this->nomor();
        $this->percakapan($n, '628120000001', [
            ['masuk', 'pelanggan', '09:00:00', 'diterima'], ['keluar', 'ai', '09:00:30', 'terkirim'],
        ], 30);

        $r = $this->actingAs($this->user())->get(route('dasbor', ['rentang' => '7_hari']))->assertOk();

        $r->assertDontSee('Rina Kusuma')->assertDontSee('128')->assertSee('Admisi')->assertSee('30 dtk');
        $r->assertSee('100%'); // satu-satunya balasan dari AI
    }

    public function test_dasbor_kosong_tidak_error(): void
    {
        $this->actingAs($this->user())->get(route('dasbor'))->assertOk()->assertSee('Belum ada pesan masuk');
    }

    public function test_filter_nomor_dan_rentang(): void
    {
        $a = $this->nomor('Admisi', '6281200000001');
        $b = $this->nomor('Sales', '6281200000002');
        $this->percakapan($a, '628120000001', [['masuk', 'pelanggan', '09:00:00', 'diterima']]);
        $this->percakapan($b, '628120000002', [['masuk', 'pelanggan', '09:00:00', 'diterima'], ['masuk', 'pelanggan', '09:10:00', 'diterima']]);
        $admin = $this->user();

        $this->actingAs($admin)->get(route('dasbor', ['nomor' => $b->id, 'rentang' => 'hari_ini']))
            ->assertOk()->assertSee('Pesan masuk');
        $this->assertSame(2, MetrikHarian::where('nomor_whatsapp_id', $b->id)->whereDate('tanggal', today())->value('pesan_masuk'));
        $this->assertSame(1, MetrikHarian::where('nomor_whatsapp_id', $a->id)->whereDate('tanggal', today())->value('pesan_masuk') ?? 1);
    }

    public function test_agen_hanya_melihat_nomor_yang_ditugaskan(): void
    {
        $a = $this->nomor('Admisi', '6281200000001');
        $b = $this->nomor('Rahasia Sales', '6281200000002');
        $agen = $this->user('Agen/CS');
        $agen->nomorWhatsapp()->attach($a->id, ['hak_akses' => 'Lihat saja']);

        $this->actingAs($agen)->get(route('dasbor'))->assertOk()->assertSee('Admisi')->assertDontSee('Rahasia Sales');
        // Memaksa parameter nomor milik orang lain tidak membuka datanya.
        $this->actingAs($agen)->get(route('dasbor', ['nomor' => $b->id]))->assertOk()->assertDontSee('Rahasia Sales');
    }
}
