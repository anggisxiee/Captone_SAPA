<?php

namespace App\Http\Controllers;

use App\Models\LogAudit;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Penelusuran log audit (US14). Hanya baca: log tidak bisa diubah atau dihapus
 * dari aplikasi, jadi tidak ada rute ubah/hapus.
 */
class LogAuditController extends Controller
{
    private const RENTANG = [
        'hari_ini' => 'Hari ini',
        '7_hari' => '7 hari terakhir',
        '30_hari' => '30 hari terakhir',
        'semua' => 'Semua waktu',
    ];

    /** Nama modul yang ramah dibaca untuk nama tabel di kolom entitas. */
    private const MODUL = [
        'users' => 'Autentikasi & pengguna',
        'nomor_whatsapp' => 'Nomor WhatsApp',
        'percakapan' => 'Kotak Masuk',
        'pesan_whatsapp' => 'Kotak Masuk',
        'pengaturan_ai' => 'Pengaturan AI',
        'artikel_pengetahuan' => 'Basis Pengetahuan',
        'kontak' => 'Kontak',
        'prospek' => 'Prospek',
        'antrean_pesan' => 'Antrean pesan',
        'insiden_risiko' => 'Pusat Risiko',
        'user_whatsapp_access' => 'Tim & Akses',
    ];

    public function index(Request $request)
    {
        $kueri = $this->kueri($request);

        $log = (clone $kueri)->with('pengguna')->latest('id')->paginate(20)->withQueryString();

        $hariIni = LogAudit::whereDate('created_at', today())->count();
        $kemarin = LogAudit::whereDate('created_at', today()->subDay())->count();

        return view('log-audit', [
            'log' => $log,
            'filter' => $this->filter($request),
            'daftarAksi' => LogAudit::select('aksi')->distinct()->orderBy('aksi')->pluck('aksi'),
            'daftarPelaku' => User::whereIn('id', LogAudit::whereNotNull('user_id')->select('user_id')->distinct())->orderBy('name')->get(['id', 'name']),
            'rentang' => self::RENTANG,
            'ringkasan' => [
                'hari_ini' => $hariIni,
                'selisih' => $kemarin > 0 ? (int) round(($hariIni - $kemarin) / $kemarin * 100) : null,
                'pengguna' => LogAudit::whereDate('created_at', today())->whereNotNull('user_id')->count(),
                'sistem' => LogAudit::whereDate('created_at', today())->whereNull('user_id')->count(),
            ],
            'modul' => self::MODUL,
        ]);
    }

    public function ekspor(Request $request): StreamedResponse
    {
        $kueri = $this->kueri($request)->with('pengguna');

        // Ekspor juga meninggalkan jejak: siapa yang mengunduh log.
        LogAudit::catat('Ekspor log audit', 'Ekspor log audit ke CSV', 'log_audit');

        return response()->streamDownload(function () use ($kueri) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Waktu', 'Pelaku', 'Aksi', 'Modul', 'ID entitas', 'Keterangan', 'Alamat IP']);
            foreach ($kueri->latest('id')->lazyById() as $l) {
                fputcsv($out, array_map([$this, 'amankanCsv'], [
                    $l->id,
                    $l->created_at?->format('Y-m-d H:i:s'),
                    $l->pengguna?->name ?? ($l->detail['pelaku_nama'] ?? null) ?? 'Sistem / AI',
                    $l->aksi,
                    self::MODUL[$l->entitas] ?? $l->entitas,
                    $l->entitas_id,
                    $l->detail['keterangan'] ?? '',
                    $l->alamat_ip,
                ]));
            }
            fclose($out);
        }, 'log-audit-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{q:string, pelaku:string, aksi:string, rentang:string} */
    private function filter(Request $request): array
    {
        $rentang = $request->input('rentang');

        return [
            'q' => trim((string) $request->input('q')),
            'pelaku' => (string) $request->input('pelaku'),
            'aksi' => (string) $request->input('aksi'),
            'rentang' => array_key_exists($rentang, self::RENTANG) ? $rentang : '7_hari',
        ];
    }

    private function kueri(Request $request): Builder
    {
        $f = $this->filter($request);
        $kueri = LogAudit::query();

        if ($f['q'] !== '') {
            $kata = '%' . addcslashes($f['q'], '%_\\') . '%';
            $kueri->where(fn ($q) => $q
                ->where('aksi', 'like', $kata)
                ->orWhere('detail', 'like', $kata)
                ->orWhere('entitas', 'like', $kata)
                ->orWhereHas('pengguna', fn ($u) => $u->where('name', 'like', $kata)));
        }

        if ($f['pelaku'] === 'sistem') {
            $kueri->whereNull('user_id');
        } elseif ($f['pelaku'] !== '') {
            $kueri->where('user_id', (int) $f['pelaku']);
        }

        if ($f['aksi'] !== '') {
            $kueri->where('aksi', $f['aksi']);
        }

        match ($f['rentang']) {
            'hari_ini' => $kueri->whereDate('created_at', today()),
            '7_hari' => $kueri->where('created_at', '>=', now()->subDays(7)->startOfDay()),
            '30_hari' => $kueri->where('created_at', '>=', now()->subDays(30)->startOfDay()),
            default => null,
        };

        return $kueri;
    }

    /** Mencegah injeksi rumus saat CSV dibuka di spreadsheet. */
    private function amankanCsv(mixed $nilai): mixed
    {
        return is_string($nilai) && preg_match('/^[=+\-@\t\r]/', $nilai) ? "'" . $nilai : $nilai;
    }
}
