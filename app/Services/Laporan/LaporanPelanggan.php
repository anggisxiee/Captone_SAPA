<?php

namespace App\Services\Laporan;

use App\Models\Kontak;
use App\Models\PesanWhatsapp;
use App\Models\Prospek;
use App\Services\Ai\AnalisisPesan;
use App\Services\Prospek\EkstraksiPesan;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Laporan manajemen: topik dan kata kunci pertanyaan terbanyak (hot keyword) serta
 * demografi prospek. Seluruhnya dihitung dari data nyata dengan aturan sederhana
 * (tanpa AI), jadi angkanya dapat ditelusuri ke pesan dan kontak asalnya.
 */
class LaporanPelanggan
{
    public const RENTANG = ['7_hari' => 7, '30_hari' => 30, '90_hari' => 90, 'semua' => null];

    private const LABEL_TOPIK = [
        'tanya_biaya' => 'Biaya dan pembayaran',
        'tanya_pendaftaran' => 'Pendaftaran dan trial',
        'tanya_jadwal' => 'Jadwal',
        'tanya_program' => 'Program dan kelas',
        'tanya_fasilitas' => 'Fasilitas dan lokasi',
        'keluhan' => 'Keluhan',
        'sapaan' => 'Sapaan dan terima kasih',
        'lainnya' => 'Lainnya',
    ];

    /** Kata yang terlalu umum untuk menjadi kata kunci. */
    private const KATA_UMUM = [
        'yang', 'dan', 'di', 'ke', 'dari', 'untuk', 'dengan', 'ini', 'itu', 'ada', 'apa', 'apakah', 'bisa', 'boleh', 'saya', 'kami', 'kita',
        'anak', 'anaknya', 'nya', 'mau', 'ingin', 'tanya', 'bertanya', 'tentang', 'info', 'informasi', 'mohon', 'minta', 'tolong', 'dong', 'ya',
        'nih', 'kak', 'bu', 'pak', 'bunda', 'ayah', 'halo', 'hai', 'selamat', 'pagi', 'siang', 'sore', 'malam', 'terima', 'kasih', 'makasih',
        'oke', 'baik', 'sudah', 'belum', 'akan', 'atau', 'juga', 'saja', 'sih', 'lah', 'kalau', 'kalo', 'jika', 'berapa', 'bagaimana', 'gimana',
        'kapan', 'dimana', 'siapa', 'kenapa', 'karena', 'agar', 'supaya', 'pada', 'dalam', 'oleh', 'sebagai', 'lebih', 'sangat', 'banget', 'masih',
        'lagi', 'hari', 'bulan', 'sekali', 'punya', 'tidak', 'nggak', 'gak', 'ga', 'tak', 'bukan', 'jadi', 'lalu', 'terus', 'namun', 'tapi',
        'sama', 'semua', 'setiap', 'satu', 'dua', 'tiga', 'bisakah', 'adakah', 'sebelum', 'setelah', 'sampai', 'hingga', 'sedang', 'telah',
        'anda', 'kamu', 'aku', 'gambar', 'infonya', 'jawab', 'dulu', 'lagi', 'cek', 'sebentar',
    ];

    public function __construct(
        private readonly EkstraksiPesan $ekstraksi,
        private readonly AnalisisPesan $analisis,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function susun(string $kunciRentang, ?int $nomorId): array
    {
        $hari = self::RENTANG[$kunciRentang] ?? null;
        $mulai = $hari ? today()->subDays($hari - 1) : null;
        $mulaiLalu = $hari ? $mulai->copy()->subDays($hari) : null;

        $pesan = $this->pesanMasuk($nomorId, $mulai);
        $pesanLalu = $hari ? $this->pesanMasuk($nomorId, $mulaiLalu, $mulai) : collect();

        return [
            'rentang' => $kunciRentang,
            'mulai' => $mulai,
            'sampai' => today(),
            'jumlahPesan' => $pesan->count(),
            'adaPembanding' => $pesanLalu->isNotEmpty(),
            'topikUtama' => collect($this->topik($pesan, collect()))->first(fn ($t) => !in_array($t['kunci'], ['lainnya', 'sapaan'], true))['label'] ?? '-',
            'topik' => $this->topik($pesan, $pesanLalu),
            'kataKunci' => $this->kataKunci($pesan, $pesanLalu),
            'pertanyaanTeratas' => $this->pertanyaanTeratas($pesan),
            'artikelTeratas' => $this->artikelTeratas($nomorId, $mulai),
            'demografi' => $this->demografi($nomorId, $mulai),
            'dibuatPada' => now(),
        ];
    }

    /** @return Collection<int, PesanWhatsapp> */
    private function pesanMasuk(?int $nomorId, ?CarbonInterface $mulai, ?CarbonInterface $sampai = null): Collection
    {
        return PesanWhatsapp::where('arah', 'masuk')
            ->when($nomorId, fn ($q) => $q->whereHas('percakapan', fn ($p) => $p->where('nomor_whatsapp_id', $nomorId)))
            ->when($mulai, fn ($q) => $q->where('created_at', '>=', $mulai->copy()->startOfDay()))
            ->when($sampai, fn ($q) => $q->where('created_at', '<', $sampai->copy()->startOfDay()))
            ->get(['id', 'isi', 'created_at'])
            // Lampiran tanpa teks (mis. "[Gambar]") bukan pertanyaan.
            ->reject(fn ($m) => str_starts_with(trim($m->isi), '['))
            ->values();
    }

    private function topikPesan(string $isi): string
    {
        if ($this->analisis->basaBasi($isi) !== null) {
            return 'sapaan';
        }

        return $this->ekstraksi->ekstrak($isi)['maksud'];
    }

    /** @return array<int, array{kunci:string, label:string, jumlah:int, persen:int, selisih:?int}> */
    private function topik(Collection $pesan, Collection $pesanLalu): array
    {
        $hitung = $pesan->countBy(fn ($m) => $this->topikPesan($m->isi));
        $lalu = $pesanLalu->countBy(fn ($m) => $this->topikPesan($m->isi));
        $total = max(1, $pesan->count());

        return $hitung->sortDesc()->map(fn ($jumlah, $kunci) => [
            'kunci' => $kunci,
            'label' => self::LABEL_TOPIK[$kunci] ?? ucfirst($kunci),
            'jumlah' => $jumlah,
            'persen' => (int) round($jumlah / $total * 100),
            'selisih' => ($lalu[$kunci] ?? 0) > 0 ? (int) round(($jumlah - $lalu[$kunci]) / $lalu[$kunci] * 100) : null,
        ])->values()->all();
    }

    /** @return array<int, array{kata:string, jumlah:int, selisih:?int}> */
    private function kataKunci(Collection $pesan, Collection $pesanLalu, int $batas = 15): array
    {
        $sekarang = $this->hitungKata($pesan);
        $lalu = $this->hitungKata($pesanLalu);

        return $sekarang->sortDesc()->take($batas)->map(fn ($jumlah, $kata) => [
            'kata' => $kata,
            'jumlah' => $jumlah,
            'selisih' => ($lalu[$kata] ?? 0) > 0 ? (int) round(($jumlah - $lalu[$kata]) / $lalu[$kata] * 100) : null,
        ])->values()->all();
    }

    /** Satu kata dihitung sekali per pesan agar satu pesan panjang tidak mendominasi. */
    private function hitungKata(Collection $pesan): Collection
    {
        $hitung = [];

        foreach ($pesan as $m) {
            $kata = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($m->isi), -1, PREG_SPLIT_NO_EMPTY);
            $unik = array_unique(array_filter($kata, fn ($k) => mb_strlen($k) >= 3 && !ctype_digit($k) && !in_array($k, self::KATA_UMUM, true)));

            foreach ($unik as $k) {
                $hitung[$k] = ($hitung[$k] ?? 0) + 1;
            }
        }

        return collect($hitung);
    }

    /** @return array<int, array{teks:string, jumlah:int, topik:string}> */
    private function pertanyaanTeratas(Collection $pesan, int $batas = 8): array
    {
        $kelompok = $pesan
            ->filter(fn ($m) => mb_strlen(trim($m->isi)) >= 12 && $this->analisis->basaBasi($m->isi) === null)
            ->groupBy(fn ($m) => $this->normalisasi($m->isi));

        return $kelompok
            ->map(fn ($g) => ['teks' => $this->samarkan(trim($g->last()->isi)), 'jumlah' => $g->count(), 'topik' => self::LABEL_TOPIK[$this->topikPesan($g->first()->isi)] ?? 'Lainnya'])
            ->sortByDesc('jumlah')->values()
            ->take($batas)->all();
    }

    private function normalisasi(string $isi): string
    {
        return trim(preg_replace('/\s+/u', ' ', preg_replace('/[^\p{L}\p{N}\s]/u', '', mb_strtolower($isi))));
    }

    /** Nomor telepon dan email dihapus dari contoh pesan yang ikut ke laporan. */
    private function samarkan(string $teks): string
    {
        $teks = preg_replace('/[\w.+-]+@[\w-]+\.[\w.-]+/u', '[email]', $teks);

        return preg_replace('/(?<!\d)(?:\+?62|0)[\d\s-]{8,}\d/u', '[nomor]', $teks);
    }

    /** Artikel basis pengetahuan yang paling sering dipakai AI untuk menjawab. */
    private function artikelTeratas(?int $nomorId, ?CarbonInterface $mulai, int $batas = 6): array
    {
        $hitung = [];

        PesanWhatsapp::where('arah', 'keluar')->where('jenis_pengirim', 'ai')->whereNotNull('meta_ai')
            ->when($nomorId, fn ($q) => $q->whereHas('percakapan', fn ($p) => $p->where('nomor_whatsapp_id', $nomorId)))
            ->when($mulai, fn ($q) => $q->where('created_at', '>=', $mulai->copy()->startOfDay()))
            ->get(['meta_ai'])
            ->each(function ($m) use (&$hitung) {
                foreach (($m->meta_ai['sumber'] ?? []) as $s) {
                    $judul = $s['judul'] ?? null;
                    if ($judul) {
                        $hitung[$judul] = ($hitung[$judul] ?? 0) + 1;
                    }
                }
            });

        arsort($hitung);

        return collect($hitung)->take($batas)->map(fn ($jumlah, $judul) => ['judul' => $judul, 'jumlah' => $jumlah])->values()->all();
    }

    /** @return array<string, mixed> */
    private function demografi(?int $nomorId, ?CarbonInterface $mulai): array
    {
        $prospek = Prospek::with('kontak')
            ->when($nomorId, fn ($q) => $q->whereHas('kontak.percakapan', fn ($p) => $p->where('nomor_whatsapp_id', $nomorId)))
            ->when($mulai, fn ($q) => $q->where('created_at', '>=', $mulai->copy()->startOfDay()))
            ->get();

        $total = $prospek->count();
        $kontak = $prospek->pluck('kontak')->filter();

        $urutKelas = fn (array $d) => collect($d)->sortBy(fn ($x) => $x['label'] === 'Belum diketahui' ? 999 : (int) $x['label'])->values()->all();

        $tahap = collect(Prospek::TAHAP)->map(fn ($t) => ['label' => ucfirst($t), 'jumlah' => $prospek->where('tahap', $t)->count()])->all();

        $sebaran = fn (Collection $nilai) => $this->sebaran($nilai, $total);

        return [
            'total' => $total,
            'jenjang' => $sebaran($kontak->map(fn (Kontak $k) => $k->jenjang)),
            'kelas' => $urutKelas($sebaran($kontak->map(fn (Kontak $k) => $k->kelas))),
            'mapel' => $sebaran($kontak->flatMap(fn (Kontak $k) => $k->mapel ? array_map('trim', explode(',', $k->mapel)) : [null])),
            'kota' => $sebaran($kontak->map(fn (Kontak $k) => $k->kota)),
            'sumber' => $sebaran($kontak->map(fn (Kontak $k) => $k->sumber)),
            'tahap' => array_map(fn ($t) => $t + ['persen' => $total ? (int) round($t['jumlah'] / $total * 100) : 0], $tahap),
            'skor' => [
                ['label' => 'Tinggi (70-100)', 'jumlah' => $prospek->where('skor', '>=', config('prospek.ambang_tinggi'))->count()],
                ['label' => 'Sedang (40-69)', 'jumlah' => $prospek->where('skor', '>=', config('prospek.ambang_sedang'))->where('skor', '<', config('prospek.ambang_tinggi'))->count()],
                ['label' => 'Rendah (0-39)', 'jumlah' => $prospek->where('skor', '<', config('prospek.ambang_sedang'))->count()],
            ],
            'konversi' => $total ? (int) round($prospek->where('tahap', 'daftar')->count() / $total * 100) : null,
        ];
    }

    /** @return array<int, array{label:string, jumlah:int, persen:int}> */
    private function sebaran(Collection $nilai, int $total): array
    {
        $dasar = max(1, $nilai->count());

        return $nilai->map(fn ($v) => ($v === null || $v === '') ? 'Belum diketahui' : (string) $v)
            ->countBy()->sortDesc()
            ->map(fn ($jumlah, $label) => ['label' => (string) $label, 'jumlah' => $jumlah, 'persen' => (int) round($jumlah / $dasar * 100)])
            ->values()->all();
    }
}
