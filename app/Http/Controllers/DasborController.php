<?php

namespace App\Http\Controllers;

use App\Models\AntreanPesan;
use App\Models\MetrikHarian;
use App\Models\NomorWhatsapp;
use App\Models\Percakapan;
use App\Models\PesanWhatsapp;
use App\Models\Prospek;
use App\Services\Metrik\HitungMetrikHarian;
use App\Support\AksesNomor;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Dasbor dengan data nyata dari metrik_harian (US13). */
class DasborController extends Controller
{
    private const RENTANG = ['hari_ini' => 1, '7_hari' => 7, '30_hari' => 30];

    public function index(Request $request, HitungMetrikHarian $hitung)
    {
        $pengguna = $request->user();
        $boleh = AksesNomor::dapatDilihat($pengguna);

        $daftarNomor = NomorWhatsapp::when($boleh !== null, fn ($q) => $q->whereIn('id', $boleh))->orderBy('label')->get();

        $nomorDipilih = $request->input('nomor');
        $idNomor = $daftarNomor->pluck('id')->all();
        if ($nomorDipilih !== null && $nomorDipilih !== '' && in_array((int) $nomorDipilih, $idNomor, true)) {
            $idNomor = [(int) $nomorDipilih];
        } else {
            $nomorDipilih = '';
        }

        $kunci = array_key_exists($request->input('rentang'), self::RENTANG) ? $request->input('rentang') : '7_hari';
        $hari = self::RENTANG[$kunci];

        // Hari ini selalu segar; hari-hari lalu sudah diisi oleh jadwal metrik:hitung.
        foreach ($idNomor as $id) {
            $hitung->hitung($id, now());
        }

        $mulai = today()->subDays($hari - 1);
        $mulaiLalu = $mulai->copy()->subDays($hari);

        $periode = MetrikHarian::whereIn('nomor_whatsapp_id', $idNomor)->where('tanggal', '>=', $mulai->toDateString())->get();
        $lalu = MetrikHarian::whereIn('nomor_whatsapp_id', $idNomor)
            ->whereBetween('tanggal', [$mulaiLalu->toDateString(), $mulai->copy()->subDay()->toDateString()])->get();

        $masuk = $periode->sum('pesan_masuk');
        $masukLalu = $lalu->sum('pesan_masuk');

        $bobot = $periode->where('rata_waktu_balas', '>', 0);
        $waktuBalas = $bobot->sum('pesan_masuk') > 0
            ? (int) round($bobot->sum(fn ($m) => $m->rata_waktu_balas * $m->pesan_masuk) / $bobot->sum('pesan_masuk'))
            : null;
        $bobotLalu = $lalu->where('rata_waktu_balas', '>', 0);
        $waktuBalasLalu = $bobotLalu->sum('pesan_masuk') > 0
            ? (int) round($bobotLalu->sum(fn ($m) => $m->rata_waktu_balas * $m->pesan_masuk) / $bobotLalu->sum('pesan_masuk'))
            : null;

        $prospekBaru = $periode->sum('prospek_baru');
        $konversi = $periode->sum('konversi');

        $belumDibalas = Percakapan::whereIn('nomor_whatsapp_id', $idNomor)->where('belum_dibaca', '>', 0)->count();

        $ai = $periode->sum('balasan_ai');
        $manusia = $periode->sum('balasan_manusia');
        $totalBalasan = $ai + $manusia;

        // Grafik: minimal 7 hari agar bentuknya terbaca.
        $hariGrafik = max(7, $hari);
        $perHari = MetrikHarian::whereIn('nomor_whatsapp_id', $idNomor)
            ->where('tanggal', '>=', today()->subDays($hariGrafik - 1)->toDateString())
            ->get()->groupBy(fn ($m) => $m->tanggal->toDateString())->map->sum('pesan_masuk');

        $grafik = collect(range($hariGrafik - 1, 0))->map(function ($i) use ($perHari) {
            $t = today()->subDays($i);

            return ['tanggal' => $t, 'nilai' => (int) ($perHari[$t->toDateString()] ?? 0)];
        });

        $puncakHari = $grafik->sortByDesc('nilai')->first();

        return view('dasbor', [
            'daftarNomor' => $daftarNomor,
            'nomorDipilih' => $nomorDipilih,
            'kunciRentang' => $kunci,
            'rentang' => ['hari_ini' => 'Hari ini', '7_hari' => '7 hari', '30_hari' => '30 hari'],
            'stats' => [
                'masuk' => $masuk,
                'selisihMasuk' => $this->persen($masuk, $masukLalu),
                'waktuBalas' => $waktuBalas,
                'selisihWaktuBalas' => $waktuBalas !== null && $waktuBalasLalu ? $this->persen($waktuBalas, $waktuBalasLalu) : null,
                'belumDibalas' => $belumDibalas,
                'prospekBaru' => $prospekBaru,
                'konversiPersen' => $prospekBaru > 0 ? (int) round($konversi / $prospekBaru * 100) : null,
                'konversi' => $konversi,
            ],
            'grafik' => $grafik,
            'grafikMaks' => max(1, $grafik->max('nilai')),
            'puncak' => $puncakHari && $puncakHari['nilai'] > 0 ? [
                'hari' => $puncakHari['tanggal']->translatedFormat('l'),
                'nilai' => $puncakHari['nilai'],
                'jam' => $this->jamTersibuk($idNomor, $mulai),
            ] : null,
            'balasan' => [
                'ai' => $ai,
                'manusia' => $manusia,
                'persenAi' => $totalBalasan > 0 ? (int) round($ai / $totalBalasan * 100) : null,
            ],
            'eskalasi' => Percakapan::whereIn('nomor_whatsapp_id', $idNomor)->where('updated_at', '>=', $mulai)->where('penangan', 'agen')->count(),
            'perNomor' => $daftarNomor->whereIn('id', $idNomor)->map(function ($n) use ($periode) {
                $m = $periode->where('nomor_whatsapp_id', $n->id);
                $berbobot = $m->where('rata_waktu_balas', '>', 0);

                return [
                    'nomor' => $n,
                    'masuk' => $m->sum('pesan_masuk'),
                    'keluar' => $m->sum('pesan_keluar'),
                    'pending' => AntreanPesan::where('nomor_whatsapp_id', $n->id)->whereIn('keputusan', ['Kirim', 'Ditunda', 'Ditahan'])->count(),
                    'balas' => $berbobot->sum('pesan_masuk') > 0
                        ? (int) round($berbobot->sum(fn ($x) => $x->rata_waktu_balas * $x->pesan_masuk) / $berbobot->sum('pesan_masuk'))
                        : null,
                ];
            })->values(),
            'prospekPrioritas' => Prospek::with('kontak')
                ->whereNotIn('tahap', ['daftar', 'batal'])
                ->whereHas('kontak.percakapan', fn ($q) => $q->whereIn('nomor_whatsapp_id', $idNomor))
                ->orderByDesc('skor')->limit(4)->get(),
        ]);
    }

    private function persen(int|float $sekarang, int|float $lalu): ?int
    {
        return $lalu > 0 ? (int) round(($sekarang - $lalu) / $lalu * 100) : null;
    }

    /** Rentang dua jam tersibuk untuk pesan masuk, mis. "13.00–15.00". */
    private function jamTersibuk(array $idNomor, Carbon $mulai): ?string
    {
        $perJam = PesanWhatsapp::where('arah', 'masuk')
            ->whereHas('percakapan', fn ($q) => $q->whereIn('nomor_whatsapp_id', $idNomor))
            ->where('created_at', '>=', $mulai)
            ->pluck('created_at')
            ->countBy(fn ($t) => (int) $t->format('G'));

        if ($perJam->isEmpty()) {
            return null;
        }

        $terbaik = collect(range(0, 22))->sortByDesc(fn ($j) => ($perJam[$j] ?? 0) + ($perJam[$j + 1] ?? 0))->first();

        return sprintf('%02d.00–%02d.00', $terbaik, $terbaik + 2);
    }
}
