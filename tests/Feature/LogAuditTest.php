<?php

namespace Tests\Feature;

use App\Models\LogAudit;
use App\Models\NomorWhatsapp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** US14 (log audit) dan US15 (Tim & Akses tercatat dan terlindungi). */
class LogAuditTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $peran, string $email = null, string $status = 'Aktif'): User
    {
        return User::create([
            'name' => $peran . ' Uji', 'email' => $email ?? strtolower(str_replace('/', '', $peran)) . '@t.test',
            'password' => bcrypt('password123'), 'role' => $peran, 'status' => $status,
        ]);
    }

    private function isi(): void
    {
        $a = $this->user('Agen/CS');
        LogAudit::catat('Login', 'Pengguna berhasil masuk.', 'users', $a->id, $a->id);
        LogAudit::catat('Ubah pengaturan AI', 'Ambang 0,58 → 0,62', 'pengaturan_ai', $a->id, 1, ['sebelum' => '0,58', 'sesudah' => '0,62']);
        LogAudit::catat('Eskalasi AI', 'Percakapan #4 dieskalasi', 'percakapan', null, 4);
    }

    public function test_hanya_supervisor_dan_administrator_boleh_membuka(): void
    {
        $this->actingAs($this->user('Agen/CS'))->get(route('log-audit'))->assertRedirect(route('dasbor'));
        $this->actingAs($this->user('Supervisor'))->get(route('log-audit'))->assertOk();
        $this->actingAs($this->user('Administrator'))->get(route('log-audit'))->assertOk();
    }

    public function test_menampilkan_catatan_nyata_dan_bukan_data_contoh(): void
    {
        $this->isi();

        $this->actingAs($this->user('Administrator'))->get(route('log-audit', ['rentang' => 'hari_ini']))
            ->assertOk()
            ->assertSee('Ubah pengaturan AI')
            ->assertSee('Percakapan #4 dieskalasi')
            ->assertDontSee('Raka Pratama');
    }

    public function test_filter_aksi_pelaku_dan_pencarian(): void
    {
        $this->isi();
        $admin = $this->user('Administrator');

        $this->actingAs($admin)->get(route('log-audit', ['aksi' => 'Eskalasi AI', 'rentang' => 'semua']))
            ->assertSee('Percakapan #4 dieskalasi')->assertDontSee('Ambang 0,58');

        $this->actingAs($admin)->get(route('log-audit', ['pelaku' => 'sistem', 'rentang' => 'semua']))
            ->assertSee('Percakapan #4 dieskalasi')->assertDontSee('Ambang 0,58');

        $this->actingAs($admin)->get(route('log-audit', ['q' => 'ambang', 'rentang' => 'semua']))
            ->assertSee('Ambang 0,58')->assertDontSee('Percakapan #4 dieskalasi');
    }

    public function test_filter_rentang_waktu(): void
    {
        $this->isi();
        LogAudit::query()->where('aksi', 'Login')->update(['created_at' => now()->subDays(10)]);
        $admin = $this->user('Administrator');

        $this->actingAs($admin)->get(route('log-audit', ['rentang' => '7_hari']))->assertDontSee('Pengguna berhasil masuk.');
        $this->actingAs($admin)->get(route('log-audit', ['rentang' => '30_hari']))->assertSee('Pengguna berhasil masuk.');
    }

    public function test_paginasi_dua_puluh_per_halaman(): void
    {
        foreach (range(1, 45) as $i) {
            LogAudit::catat('Aksi uji', "catatan nomor {$i}", 'users');
        }

        $r = $this->actingAs($this->user('Administrator'))->get(route('log-audit', ['rentang' => 'semua']));

        $r->assertSee('Menampilkan 1–20 dari')->assertSee('catatan nomor 45')->assertDontSee('catatan nomor 20.');
    }

    public function test_log_tidak_bisa_diubah_atau_dihapus_lewat_http(): void
    {
        $this->isi();
        $admin = $this->user('Administrator');
        $id = LogAudit::first()->id;

        $this->actingAs($admin)->delete("/log-audit/{$id}")->assertNotFound();
        $this->actingAs($admin)->put("/log-audit/{$id}")->assertNotFound();
        $this->assertSame(3, LogAudit::count());
    }

    public function test_ekspor_csv_mencatat_dirinya_dan_menetralkan_rumus(): void
    {
        $this->isi();
        LogAudit::catat('Aksi uji', '=HYPERLINK("http://x")', 'users');

        $r = $this->actingAs($this->user('Administrator'))->get(route('log-audit.ekspor', ['rentang' => 'semua']));

        $r->assertOk();
        $isi = $r->streamedContent();
        $this->assertStringContainsString('Ubah pengaturan AI', $isi);
        $this->assertStringContainsString("'=HYPERLINK", $isi);
        $this->assertDatabaseHas('log_audit', ['aksi' => 'Ekspor log audit']);
    }

    public function test_nama_pelaku_tetap_tampil_setelah_akun_dihapus(): void
    {
        $a = $this->user('Agen/CS', 'dihapus@t.test');
        $this->actingAs($a);
        LogAudit::catat('Login', 'Masuk', 'users');
        $a->delete();

        $this->actingAs($this->user('Administrator'))->get(route('log-audit', ['rentang' => 'semua']))
            ->assertSee('Agen/CS Uji');
    }

    // --- US15: Tim & Akses ---------------------------------------------------------------------

    public function test_tim_akses_mencatat_tambah_ubah_status_dan_hapus(): void
    {
        $admin = $this->user('Administrator');
        $nomor = NomorWhatsapp::create(['label' => 'Admisi', 'nomor' => '6281200000001']);

        $this->actingAs($admin)->post(route('tim-akses.store'), [
            'name' => 'Baru', 'email' => 'baru@t.test', 'password' => 'password123', 'role' => 'Agen/CS',
            'akses' => [$nomor->id => 'Balas chat'],
        ])->assertRedirect();
        $baru = User::where('email', 'baru@t.test')->first();
        $this->assertDatabaseHas('log_audit', ['aksi' => 'Tambah pengguna', 'entitas_id' => $baru->id]);

        $this->actingAs($admin)->put(route('tim-akses.update', $baru), [
            'name' => 'Baru', 'email' => 'baru@t.test', 'role' => 'Agen/CS', 'status' => 'Aktif',
            'akses' => [$nomor->id => 'Lihat saja'],
        ])->assertRedirect();
        $log = LogAudit::where('aksi', 'Ubah pengguna')->first();
        $this->assertSame(['Admisi' => 'Balas chat'], $log->detail['sebelum']['akses']);
        $this->assertSame(['Admisi' => 'Lihat saja'], $log->detail['sesudah']['akses']);
        $this->assertStringContainsString('hak akses nomor', $log->detail['keterangan']);

        $this->actingAs($admin)->patch(route('tim-akses.status', $baru))->assertRedirect();
        $this->assertDatabaseHas('log_audit', ['aksi' => 'Ubah status pengguna', 'entitas_id' => $baru->id]);

        $this->actingAs($admin)->delete(route('tim-akses.destroy', $baru))->assertRedirect();
        $this->assertDatabaseHas('log_audit', ['aksi' => 'Hapus pengguna']);
        $this->assertDatabaseMissing('users', ['email' => 'baru@t.test']);
    }

    public function test_kata_sandi_tidak_pernah_masuk_log(): void
    {
        $admin = $this->user('Administrator');

        $this->actingAs($admin)->post(route('tim-akses.store'), [
            'name' => 'Baru', 'email' => 'baru@t.test', 'password' => 'RahasiaBanget99', 'role' => 'Agen/CS',
        ]);

        $this->assertStringNotContainsString('RahasiaBanget99', LogAudit::pluck('detail')->toJson());
    }

    public function test_administrator_aktif_terakhir_tidak_bisa_dinonaktifkan_diturunkan_atau_dihapus(): void
    {
        $admin = $this->user('Administrator');
        $lain = $this->user('Administrator', 'lain@t.test', 'Nonaktif'); // tidak dihitung: nonaktif

        $this->actingAs($admin)->patch(route('tim-akses.status', $admin))->assertSessionHas('error');
        $this->actingAs($admin)->delete(route('tim-akses.destroy', $admin))->assertSessionHas('error');
        $this->actingAs($admin)->put(route('tim-akses.update', $admin), [
            'name' => 'X', 'email' => $admin->email, 'role' => 'Supervisor', 'status' => 'Aktif',
        ])->assertSessionHasErrors('role');

        $admin->refresh();
        $this->assertSame('Administrator', $admin->role);
        $this->assertSame('Aktif', $admin->status);
    }

    public function test_administrator_tidak_bisa_menonaktifkan_diri_sendiri_meski_ada_admin_lain(): void
    {
        $admin = $this->user('Administrator');
        $this->user('Administrator', 'lain@t.test');

        $this->actingAs($admin)->patch(route('tim-akses.status', $admin))->assertSessionHas('error');
        $this->actingAs($admin)->delete(route('tim-akses.destroy', $admin))->assertSessionHas('error');
        $this->assertSame('Aktif', $admin->fresh()->status);
    }

    public function test_agen_tidak_bisa_membuka_tim_akses(): void
    {
        $this->actingAs($this->user('Agen/CS'))->get(route('tim-akses'))->assertRedirect(route('dasbor'));
        $this->actingAs($this->user('Supervisor', 's@t.test'))->get(route('tim-akses'))->assertRedirect(route('dasbor'));
    }
}
