<?php

namespace Tests\Feature;

use App\Models\ArtikelPengetahuan;
use App\Services\Pengetahuan\PencarianArtikel;
use Database\Seeders\ArtikelDemoLanjutanSeeder;
use Database\Seeders\ArtikelDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Seeder artikel demo: aman diulang, sesuai batas form, dan menjawab pertanyaan umum. */
class ArtikelDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    private function isi(): void
    {
        $this->seed(ArtikelDemoSeeder::class);
        $this->seed(ArtikelDemoLanjutanSeeder::class);
    }

    public function test_aman_dijalankan_berulang_dan_judul_unik(): void
    {
        $this->isi();
        $jumlah = ArtikelPengetahuan::count();
        $this->isi();

        $this->assertSame($jumlah, ArtikelPengetahuan::count());
        $this->assertGreaterThanOrEqual(100, $jumlah);
        $this->assertSame($jumlah, ArtikelPengetahuan::distinct('judul')->count('judul'));
    }

    public function test_semua_artikel_memenuhi_batas_form_dan_kategori_sah(): void
    {
        $this->isi();

        foreach (ArtikelPengetahuan::all() as $a) {
            $this->assertLessThanOrEqual(255, mb_strlen($a->judul), $a->judul);
            $this->assertLessThanOrEqual(255, mb_strlen((string) $a->label), $a->judul);
            $this->assertLessThanOrEqual(20000, mb_strlen($a->isi), $a->judul);
            $this->assertArrayHasKey($a->kategori, ArtikelPengetahuan::KATEGORI, $a->judul);
            $this->assertNotSame('', trim($a->isi));
        }
    }

    /** @dataProvider pertanyaan */
    public function test_pertanyaan_umum_menemukan_artikel_yang_tepat(string $pertanyaan, string $judulDiharapkan): void
    {
        $this->isi();
        $cari = app(PencarianArtikel::class);

        $judul = collect($cari->relevan($cari->cari($pertanyaan, 5)))->map(fn ($h) => $h['artikel']->judul);

        $this->assertContains($judulDiharapkan, $judul->all(), "'{$pertanyaan}' tidak menemukan '{$judulDiharapkan}'");
    }

    public static function pertanyaan(): array
    {
        return [
            ['Ada kelas olimpiade matematika?', 'Persiapan olimpiade sains (OSN)'],
            ['Ada kelas bahasa Mandarin?', 'Program yang belum tersedia'],
            ['Bisa cuti dulu sebulan?', 'Cuti belajar sementara'],
            ['Kalau hujan deras kelasnya gimana?', 'Kelas saat cuaca buruk atau keadaan darurat'],
            ['Bayarnya lewat apa? bisa QRIS?', 'Metode pembayaran'],
            ['Ada beasiswa untuk yatim?', 'Beasiswa dan keringanan biaya'],
            ['Ada tes masuk?', 'Tes penempatan (placement test)'],
            ['Ada mushola?', 'Mushola, toilet, dan air minum'],
            ['Boleh minta brosurnya?', 'Brosur dan katalog program'],
            ['Kalau mau masuk SMA favorit ada kelasnya?', 'Persiapan masuk SMA dan SMK (kelas 9)'],
            ['Data anak saya aman nggak?', 'Kebijakan privasi data siswa'],
            ['Anak saya ADHD bisa ikut?', 'Siswa dengan kebutuhan belajar khusus'],
        ];
    }

    public function test_artikel_garansi_resmi_tetap_draf_dan_tidak_ditimpa(): void
    {
        $this->isi();

        // Draf garansi dari DatabaseSeeder tidak dibuat oleh seeder demo dan tidak diubah olehnya.
        $this->assertSame(0, ArtikelPengetahuan::where('judul', 'like', '%garansi%')->where('isi', 'not like', 'DRAF%')->count());
    }
}
