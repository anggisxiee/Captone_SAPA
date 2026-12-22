<?php

namespace Tests\Feature;

use App\Models\Kontak;
use App\Models\NomorWhatsapp;
use App\Models\Percakapan;
use App\Models\PesanWhatsapp;
use App\Models\Prospek;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Saran dosen: laporan pertanyaan terbanyak, hot keyword, demografi prospek, dan PDF. */
class LaporanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-20 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(string $peran = 'Supervisor'): User
    {
        return User::create(['name' => $peran . ' Uji', 'email' => uniqid('u') . '@t.test', 'password' => bcrypt('x'), 'role' => $peran, 'status' => 'Aktif']);
    }

    private function nomor(string $label = 'Admisi', string $no = '6281200000001'): NomorWhatsapp
    {
        return NomorWhatsapp::create(['label' => $label, 'nomor' => $no, 'status_sesi' => 'Tersambung']);
    }

    private function chat(NomorWhatsapp $n, string $tel, array $isi, array $kontak = [], ?string $tahap = null, int $hariLalu = 1, int $skor = 50): Percakapan
    {
        $k = Kontak::create(['nomor_telepon' => $tel, 'nama' => 'P ' . $tel] + $kontak);
        $p = Percakapan::create(['nomor_whatsapp_id' => $n->id, 'kontak_id' => $k->id]);
        foreach ($isi as $teks) {
            $m = PesanWhatsapp::create(['percakapan_id' => $p->id, 'arah' => 'masuk', 'jenis_pengirim' => 'pelanggan', 'isi' => $teks, 'status' => 'diterima']);
            $m->forceFill(['created_at' => now()->subDays($hariLalu)])->save();
        }
        if ($tahap) {
            $pr = Prospek::create(['kontak_id' => $k->id, 'tahap' => $tahap, 'skor' => $skor]);
            $pr->forceFill(['created_at' => now()->subDays($hariLalu)])->save();
        }

        return $p;
    }

    private function isiData(): NomorWhatsapp
    {
        $n = $this->nomor();
        $this->chat($n, '628120000001', ['Berapa biaya bimbel matematika kelas 8 SMP?'], ['jenjang' => 'SMP', 'kelas' => '8', 'mapel' => 'Matematika', 'kota' => 'Bandung', 'sumber' => 'WhatsApp'], 'daftar', 1, 80);
        $this->chat($n, '628120000002', ['Berapa biaya bimbel matematika kelas 8 SMP?', 'Halo selamat siang'], ['jenjang' => 'SMP', 'kelas' => '8', 'mapel' => 'Matematika, Fisika', 'sumber' => 'WhatsApp'], 'tertarik', 2, 55);
        $this->chat($n, '628120000003', ['Jadwal kelas UTBK hari apa saja?'], ['jenjang' => 'SMA', 'kelas' => '12'], 'baru', 3, 20);
        $this->chat($n, '628120000004', ['Biaya pendaftaran berapa? hubungi 081234567890 atau a@b.com'], [], null);
        PesanWhatsapp::query()->where('isi', 'like', '%UTBK%')->count();

        return $n;
    }

    public function test_hanya_supervisor_dan_administrator(): void
    {
        $this->actingAs($this->user('Agen/CS'))->get(route('laporan'))->assertRedirect(route('dasbor'));
        $this->actingAs($this->user('Agen/CS'))->get(route('laporan.pdf'))->assertRedirect(route('dasbor'));
        $this->actingAs($this->user('Supervisor'))->get(route('laporan'))->assertOk();
        $this->actingAs($this->user('Administrator'))->get(route('laporan'))->assertOk();
    }

    public function test_topik_terbanyak_dan_perbandingan_periode_lalu(): void
    {
        $n = $this->nomor();
        $this->chat($n, '628120000001', ['Berapa biaya bimbelnya?', 'Cicilan biaya bisa?', 'Jadwal kelas kapan?'], hariLalu: 2);
        $this->chat($n, '628120000002', ['Ada diskon biaya?'], hariLalu: 40); // periode 30 hari sebelumnya... lihat di bawah

        $laporan = app(\App\Services\Laporan\LaporanPelanggan::class)->susun('30_hari', null);

        $this->assertSame(3, $laporan['jumlahPesan']);
        $this->assertSame('tanya_biaya', $laporan['topik'][0]['kunci']);
        $this->assertSame(2, $laporan['topik'][0]['jumlah']);
        $this->assertSame(67, $laporan['topik'][0]['persen']);
        // 1 pesan biaya di periode lalu (hari ke-31..60) → naik 100%
        $this->assertSame(100, $laporan['topik'][0]['selisih']);
    }

    public function test_hot_keyword_membuang_kata_umum_dan_menghitung_per_pesan(): void
    {
        $n = $this->nomor();
        $this->chat($n, '628120000001', ['Halo kak, mau tanya biaya matematika matematika matematika', 'Biaya fisika berapa ya?', 'Info biaya dong']);

        $kata = collect(app(\App\Services\Laporan\LaporanPelanggan::class)->susun('7_hari', null)['kataKunci'])->pluck('jumlah', 'kata');

        $this->assertSame(3, $kata['biaya']);
        $this->assertSame(1, $kata['matematika']); // sekali per pesan
        $this->assertArrayNotHasKey('halo', $kata->all());
        $this->assertArrayNotHasKey('tanya', $kata->all());
        $this->assertArrayNotHasKey('berapa', $kata->all());
    }

    public function test_pertanyaan_sama_dikelompokkan_sapaan_dan_lampiran_diabaikan_kontak_disamarkan(): void
    {
        $this->isiData();
        $n = NomorWhatsapp::first();
        $this->chat($n, '628120000009', ['[Gambar]', 'halo']);

        $laporan = app(\App\Services\Laporan\LaporanPelanggan::class)->susun('30_hari', null);
        $teks = collect($laporan['pertanyaanTeratas'])->pluck('jumlah', 'teks');

        $this->assertSame(2, $teks['Berapa biaya bimbel matematika kelas 8 SMP?']);
        $this->assertNotEmpty(collect($laporan['pertanyaanTeratas'])->first(fn ($p) => str_contains($p['teks'], '[nomor]') && str_contains($p['teks'], '[email]')));
        $this->assertStringNotContainsString('081234567890', json_encode($laporan['pertanyaanTeratas']));
        $this->assertFalse(collect($laporan['pertanyaanTeratas'])->contains(fn ($p) => $p['teks'] === 'halo' || $p['teks'] === '[Gambar]'));
    }

    public function test_demografi_prospek(): void
    {
        $this->isiData();

        $d = app(\App\Services\Laporan\LaporanPelanggan::class)->susun('30_hari', null)['demografi'];

        $this->assertSame(3, $d['total']);
        $this->assertSame(['SMP' => 2, 'SMA' => 1], collect($d['jenjang'])->pluck('jumlah', 'label')->all());
        $this->assertSame('8', $d['kelas'][0]['label']);
        $this->assertSame(2, collect($d['mapel'])->firstWhere('label', 'Matematika')['jumlah']);
        $this->assertSame(1, collect($d['mapel'])->firstWhere('label', 'Fisika')['jumlah']);
        $this->assertSame(2, collect($d['kota'])->firstWhere('label', 'Belum diketahui')['jumlah']);
        $this->assertSame(33, $d['konversi']);
        $this->assertSame(1, collect($d['tahap'])->firstWhere('label', 'Daftar')['jumlah']);
        $this->assertSame([1, 1, 1], collect($d['skor'])->pluck('jumlah')->all());
    }

    public function test_filter_nomor_dan_rentang(): void
    {
        $a = $this->nomor('Admisi', '6281200000001');
        $b = $this->nomor('Sales', '6281200000002');
        $this->chat($a, '628120000001', ['Berapa biaya kelas 7?'], hariLalu: 2);
        $this->chat($b, '628120000002', ['Jadwal UTBK kapan?', 'Ada fasilitas wifi?'], hariLalu: 2);
        $this->chat($b, '628120000003', ['Biaya SMA berapa?'], hariLalu: 20);

        $svc = app(\App\Services\Laporan\LaporanPelanggan::class);

        $this->assertSame(1, $svc->susun('7_hari', $a->id)['jumlahPesan']);
        $this->assertSame(2, $svc->susun('7_hari', $b->id)['jumlahPesan']);
        $this->assertSame(3, $svc->susun('30_hari', $b->id)['jumlahPesan']);
        $this->assertSame(4, $svc->susun('semua', null)['jumlahPesan']);
    }

    public function test_artikel_yang_paling_sering_dikutip_ai(): void
    {
        $n = $this->nomor();
        $p = $this->chat($n, '628120000001', ['Biaya?']);
        foreach ([['Biaya pendaftaran'], ['Biaya pendaftaran'], ['Jadwal trial']] as [$judul]) {
            PesanWhatsapp::create(['percakapan_id' => $p->id, 'arah' => 'keluar', 'jenis_pengirim' => 'ai', 'isi' => 'x', 'status' => 'terkirim',
                'meta_ai' => ['sumber' => [['kode' => 'A', 'judul' => $judul, 'skor' => 0.8]]]]);
        }

        $a = app(\App\Services\Laporan\LaporanPelanggan::class)->susun('30_hari', null)['artikelTeratas'];

        $this->assertSame([['judul' => 'Biaya pendaftaran', 'jumlah' => 2], ['judul' => 'Jadwal trial', 'jumlah' => 1]], $a);
    }

    public function test_halaman_menampilkan_laporan_dan_tidak_error_saat_kosong(): void
    {
        $this->actingAs($this->user())->get(route('laporan'))->assertOk()->assertSee('Belum ada pesan pelanggan')->assertSee('Belum ada prospek');

        $this->isiData();
        $this->actingAs($this->user())->get(route('laporan'))->assertOk()
            ->assertSee('Biaya dan pembayaran')->assertSee('Hot keyword')->assertSee('Demografi prospek')->assertSee('Unduh PDF');
    }

    public function test_unduh_pdf_menghasilkan_berkas_pdf_dan_tercatat(): void
    {
        $this->isiData();

        $r = $this->actingAs($this->user())->get(route('laporan.pdf', ['rentang' => '30_hari']));

        $r->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $r->getContent());
        $this->assertStringContainsString('laporan-sapa-', $r->headers->get('content-disposition'));
        $this->assertDatabaseHas('log_audit', ['aksi' => 'Unduh laporan PDF']);
    }

    public function test_pdf_saat_data_kosong_tetap_terbentuk(): void
    {
        $r = $this->actingAs($this->user('Administrator'))->get(route('laporan.pdf'));

        $r->assertOk();
        $this->assertStringStartsWith('%PDF-', $r->getContent());
    }
}
