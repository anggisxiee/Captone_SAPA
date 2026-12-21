<?php

namespace Tests\Feature;

use App\Models\AntreanPesan;
use App\Models\NomorWhatsapp;
use App\Models\RiwayatAntrean;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** QA T5: ubah status di halaman Antrean dan Risiko tidak boleh mengirim ulang pesan yang sudah terkirim. */
class AntreanStatusTest extends TestCase
{
    use RefreshDatabase;

    private function supervisor(): User
    {
        return User::factory()->create(['role' => 'Supervisor', 'status' => 'Aktif']);
    }

    private function antrean(string $keputusan): AntreanPesan
    {
        $n = NomorWhatsapp::create(['label' => 'Admisi', 'nomor' => '6281200000001', 'status_sesi' => 'Tersambung']);

        return AntreanPesan::create([
            'nomor_whatsapp_id' => $n->id, 'pengirim' => $n->label, 'penerima' => '6285711110001',
            'isi_pesan' => 'Kelas TOEFL ada Senin dan Rabu.', 'keputusan' => $keputusan, 'maks_percobaan' => 3,
            'jadwal_kirim' => now(), 'terkirim_pada' => $keputusan === 'Terkirim' ? now() : null,
        ]);
    }

    public function test_pesan_terkirim_tidak_bisa_diubah_sehingga_tidak_terkirim_ulang(): void
    {
        $a = $this->antrean('Terkirim');

        $this->actingAs($this->supervisor())
            ->patch(route('antrean-risiko.status', $a->id), ['keputusan' => 'Kirim'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('Terkirim', $a->fresh()->keputusan);
        $this->assertSame(0, RiwayatAntrean::count());
        $this->assertSame(0, AntreanPesan::whereIn('keputusan', ['Kirim', 'Ditunda'])->count(), 'antrean:proses tidak boleh menemukan pesan untuk dikirim');
    }

    public function test_pesan_ditahan_tetap_bisa_disetujui_untuk_dikirim(): void
    {
        $a = $this->antrean('Ditahan');

        $this->actingAs($this->supervisor())
            ->patch(route('antrean-risiko.status', $a->id), ['keputusan' => 'Kirim'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('Kirim', $a->fresh()->keputusan);
        $this->assertSame(1, RiwayatAntrean::count());
    }

    public function test_baris_terkirim_tampil_tanpa_form_ubah_status(): void
    {
        $a = $this->antrean('Terkirim');

        $this->actingAs($this->supervisor())
            ->get(route('antrean-risiko'))
            ->assertOk()
            ->assertSee('Sudah terkirim')
            ->assertDontSee(route('antrean-risiko.status', $a->id));
    }
}
