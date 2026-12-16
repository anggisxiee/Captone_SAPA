<?php

namespace App\Http\Controllers;

use App\Models\InsidenRisiko;
use App\Models\LogAudit;
use Illuminate\Http\Request;

class InsidenRisikoController extends Controller
{
    /**
     * Menambahkan insiden risiko baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nomor_whatsapp_id' => 'nullable|exists:nomor_whatsapp,id',
            'jenis_insiden' => 'required|string|max:100',
            'tingkat_risiko' => 'required|in:Rendah,Sedang,Tinggi,Kritis',
            'deskripsi' => 'required|string',
        ]);

        $validated['status'] = 'Terbuka';
        $validated['terjadi_pada'] = now();

        $insiden = InsidenRisiko::create($validated);

        LogAudit::catat('Tambah insiden risiko', "Insiden \"{$insiden->jenis_insiden}\" ({$insiden->tingkat_risiko}) dicatat manual", 'insiden_risiko', null, $insiden->id);

        return redirect()
            ->route('antrean-risiko')
            ->with('success', 'Insiden risiko berhasil ditambahkan.');
    }

    /**
     * Mengubah status insiden risiko.
     */
    public function ubahStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:Terbuka,Ditangani,Selesai',
        ]);

        $insiden = InsidenRisiko::findOrFail($id);

        $lama = $insiden->status;

        $insiden->update([
            'status' => $validated['status'],
        ]);

        if ($lama !== $validated['status']) {
            LogAudit::catat('Ubah status insiden', "Insiden #{$insiden->id}: {$lama} → {$validated['status']}", 'insiden_risiko', null, $insiden->id, ['sebelum' => $lama, 'sesudah' => $validated['status']]);
        }

        return redirect()
            ->route('antrean-risiko')
            ->with('success', 'Status insiden berhasil diperbarui.');
    }

    /**
     * Menghapus insiden risiko.
     */
    public function destroy($id)
    {
        $insiden = InsidenRisiko::findOrFail($id);

        LogAudit::catat('Hapus insiden risiko', "Insiden \"{$insiden->jenis_insiden}\" ({$insiden->tingkat_risiko}) dihapus", 'insiden_risiko', null, $insiden->id);

        $insiden->delete();

        return redirect()
            ->route('antrean-risiko')
            ->with('success', 'Insiden risiko berhasil dihapus.');
    }
}
