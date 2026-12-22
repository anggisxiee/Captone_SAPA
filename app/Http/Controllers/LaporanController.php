<?php

namespace App\Http\Controllers;

use App\Models\LogAudit;
use App\Models\NomorWhatsapp;
use App\Services\Laporan\LaporanPelanggan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/** Laporan topik pertanyaan, hot keyword, dan demografi prospek, dengan unduhan PDF. */
class LaporanController extends Controller
{
    private const NAMA_RENTANG = [
        '7_hari' => '7 hari terakhir',
        '30_hari' => '30 hari terakhir',
        '90_hari' => '90 hari terakhir',
        'semua' => 'Semua waktu',
    ];

    public function index(Request $request, LaporanPelanggan $laporan)
    {
        [$kunci, $nomorId] = $this->parameter($request);

        return view('laporan', [
            'laporan' => $laporan->susun($kunci, $nomorId),
            'daftarNomor' => NomorWhatsapp::orderBy('label')->get(['id', 'label']),
            'nomorDipilih' => $nomorId,
            'namaRentang' => self::NAMA_RENTANG,
        ]);
    }

    public function pdf(Request $request, LaporanPelanggan $laporan)
    {
        [$kunci, $nomorId] = $this->parameter($request);
        $data = $laporan->susun($kunci, $nomorId);
        $nomor = $nomorId ? NomorWhatsapp::find($nomorId)?->label : null;

        LogAudit::catat('Unduh laporan PDF', 'Laporan ' . self::NAMA_RENTANG[$kunci] . ($nomor ? " untuk nomor {$nomor}" : ''), 'laporan');

        return Pdf::loadView('laporan-pdf', [
            'laporan' => $data,
            'namaRentang' => self::NAMA_RENTANG[$kunci],
            'namaNomor' => $nomor ?? 'Semua nomor',
            'pembuat' => $request->user()->name,
        ])->setPaper('a4')->download('laporan-sapa-' . now()->format('Ymd-His') . '.pdf');
    }

    /** @return array{0: string, 1: ?int} */
    private function parameter(Request $request): array
    {
        $kunci = array_key_exists($request->input('rentang'), self::NAMA_RENTANG) ? $request->input('rentang') : '30_hari';
        $nomorId = NomorWhatsapp::whereKey((int) $request->input('nomor'))->value('id');

        return [$kunci, $nomorId ? (int) $nomorId : null];
    }
}
