<?php

namespace App\Http\Controllers;

use App\Models\LogAudit;
use App\Models\User;
use App\Models\NomorWhatsapp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class TimAksesController extends Controller
{
    // Menampilkan daftar pengguna
    public function index()
    {
        $pengguna = User::with('aksesWhatsapp.nomorWhatsapp')
            ->orderBy('name')
            ->get();

        $nomorWhatsapp = NomorWhatsapp::orderBy('label')->get();

        return view('tim-akses', compact(
            'pengguna',
            'nomorWhatsapp'
        ));
    }

    // Menyimpan pengguna baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => [
                'required',
                Rule::in(['Agen/CS', 'Supervisor', 'Administrator']),
            ],
            'akses' => 'nullable|array',
            'akses.*' => [
                'nullable',
                Rule::in([
                    'Tidak ada',
                    'Lihat saja',
                    'Balas chat',
                    'Kelola',
                ]),
            ],
        ]);

        $baru = null;

        DB::transaction(function () use ($validated, &$baru) {
            $user = $baru = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
                'status' => 'Aktif',
            ]);

            foreach ($validated['akses'] ?? [] as $nomorId => $hakAkses) {
                if (!$hakAkses) {
                    continue;
                }

                $user->aksesWhatsapp()->create([
                    'nomor_whatsapp_id' => $nomorId,
                    'hak_akses' => $hakAkses,
                ]);
            }
        });

        LogAudit::catat('Tambah pengguna', "Akun {$baru->email} dibuat dengan peran {$baru->role}", 'users', null, $baru->id, [
            'peran' => $baru->role,
            'akses' => $this->ringkasAkses($validated['akses'] ?? []),
        ]);

        return redirect()
            ->route('tim-akses')
            ->with('success', 'Pengguna berhasil ditambahkan.');
    }

    // Menampilkan data pengguna untuk diedit
    public function edit(User $user)
    {
        $user->load('aksesWhatsapp');

        $nomorWhatsapp = NomorWhatsapp::orderBy('label')->get();

        return view('tim-akses', [
            'pengguna' => User::with('aksesWhatsapp.nomorWhatsapp')
                ->orderBy('name')
                ->get(),
            'nomorWhatsapp' => $nomorWhatsapp,
            'editUser' => $user,
        ]);
    }

    // Memperbarui data pengguna
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => 'nullable|string|min:8',
            'role' => [
                'required',
                Rule::in(['Agen/CS', 'Supervisor', 'Administrator']),
            ],
            'status' => [
                'required',
                Rule::in(['Aktif', 'Nonaktif']),
            ],
            'akses' => 'nullable|array',
            'akses.*' => [
                'nullable',
                Rule::in([
                    'Tidak ada',
                    'Lihat saja',
                    'Balas chat',
                    'Kelola',
                ]),
            ],
        ]);

        // Administrator aktif terakhir tidak boleh diturunkan atau dinonaktifkan.
        if ($this->administratorTerakhir($user)
            && ($validated['role'] !== 'Administrator' || $validated['status'] !== 'Aktif')) {
            return back()->withInput()->withErrors([
                'role' => 'Tidak bisa mengubah peran atau menonaktifkan Administrator aktif terakhir.',
            ]);
        }

        if ($user->id === auth()->id() && $validated['status'] !== 'Aktif') {
            return back()->withInput()->withErrors(['status' => 'Anda tidak bisa menonaktifkan akun Anda sendiri.']);
        }

        $lama = [
            'peran' => $user->role,
            'status' => $user->status,
            'akses' => $this->ringkasAkses($user->aksesWhatsapp()->pluck('hak_akses', 'nomor_whatsapp_id')->all()),
        ];

        DB::transaction(function () use ($validated, $user) {
            $data = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => $validated['role'],
                'status' => $validated['status'],
            ];

            if (!empty($validated['password'])) {
                $data['password'] = Hash::make($validated['password']);
            }

            $user->update($data);

            // Perbarui hak akses nomor WhatsApp
            $user->aksesWhatsapp()->delete();

            foreach ($validated['akses'] ?? [] as $nomorId => $hakAkses) {
                $user->aksesWhatsapp()->create([
                    'nomor_whatsapp_id' => $nomorId,
                    'hak_akses' => $hakAkses,
                ]);
            }
        });

        $baru = [
            'peran' => $validated['role'],
            'status' => $validated['status'],
            'akses' => $this->ringkasAkses($validated['akses'] ?? []),
        ];

        $berubah = array_keys(array_filter($baru, fn ($v, $k) => $v !== $lama[$k], ARRAY_FILTER_USE_BOTH));
        $nama = ['peran' => 'peran', 'status' => 'status', 'akses' => 'hak akses nomor'];

        LogAudit::catat(
            'Ubah pengguna',
            "Akun {$user->email} diubah" . ($berubah ? ': ' . implode(', ', array_map(fn ($k) => $nama[$k], $berubah)) : ' (data profil)'),
            'users', null, $user->id,
            ['sebelum' => $lama, 'sesudah' => $baru, 'kata_sandi_diganti' => !empty($validated['password'])]
        );

        return redirect()
            ->route('tim-akses')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    // Mengubah status aktif/nonaktif
    public function toggleStatus(User $user)
    {
        $statusBaru = $user->status === 'Aktif' ? 'Nonaktif' : 'Aktif';

        if ($statusBaru === 'Nonaktif') {
            if ($user->id === auth()->id()) {
                return back()->with('error', 'Anda tidak bisa menonaktifkan akun Anda sendiri.');
            }
            if ($this->administratorTerakhir($user)) {
                return back()->with('error', 'Administrator aktif terakhir tidak bisa dinonaktifkan.');
            }
        }

        $lama = $user->status;
        $user->update(['status' => $statusBaru]);

        LogAudit::catat('Ubah status pengguna', "Akun {$user->email}: {$lama} → {$statusBaru}", 'users', null, $user->id, ['sebelum' => $lama, 'sesudah' => $statusBaru]);

        return redirect()
            ->route('tim-akses')
            ->with('success', 'Status pengguna berhasil diperbarui.');
    }

    // Menghapus pengguna
    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak bisa menghapus akun Anda sendiri.');
        }
        if ($this->administratorTerakhir($user)) {
            return back()->with('error', 'Administrator aktif terakhir tidak bisa dihapus.');
        }

        LogAudit::catat('Hapus pengguna', "Akun {$user->email} ({$user->role}) dihapus", 'users', null, $user->id, ['peran' => $user->role]);

        $user->delete();

        return redirect()
            ->route('tim-akses')
            ->with('success', 'Pengguna berhasil dihapus.');
    }

    /** True bila pengguna ini satu-satunya Administrator yang masih aktif. */
    private function administratorTerakhir(User $user): bool
    {
        return $user->role === 'Administrator'
            && $user->status === 'Aktif'
            && !User::where('role', 'Administrator')->where('status', 'Aktif')->where('id', '!=', $user->id)->exists();
    }

    /**
     * Ringkasan hak akses per nomor untuk log, mis. {"Admisi Asentra": "Balas chat"}.
     *
     * @param  array<int|string, ?string>  $akses  nomor_whatsapp_id => hak akses
     * @return array<string, string>
     */
    private function ringkasAkses(array $akses): array
    {
        $label = NomorWhatsapp::pluck('label', 'id');
        $hasil = [];

        foreach ($akses as $nomorId => $hak) {
            if ($hak && $hak !== 'Tidak ada') {
                $hasil[$label[$nomorId] ?? "Nomor #{$nomorId}"] = $hak;
            }
        }

        ksort($hasil);

        return $hasil;
    }
}
