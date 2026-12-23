<?php

namespace Database\Seeders;

use App\Models\AktivitasProspek;
use App\Models\AntreanPesan;
use App\Models\InsidenRisiko;
use App\Models\Kontak;
use App\Models\LogAudit;
use App\Models\NomorWhatsapp;
use App\Models\Percakapan;
use App\Models\PesanWhatsapp;
use App\Models\Prospek;
use App\Models\User;
use App\Services\Metrik\HitungMetrikHarian;
use App\Services\Prospek\SkorPrioritas;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Riwayat 30 hari data DEMO (fiktif) agar dasbor, log audit, prospek, dan antrean
 * tidak kosong saat pengembangan, demo, dan UAT.
 *
 * - Semua kontak memakai nomor 0812-0000-xxxx dan label "Data demo"; semua log audit
 *   dan insiden demo ditandai. Menjalankan ulang seeder ini menghapus data demo lama
 *   lebih dulu, jadi aman diulang. Data nyata tidak disentuh.
 * - Pesan dan percakapan dibuat apa adanya lalu metrik dihitung oleh kode produksi
 *   (HitungMetrikHarian), bukan angka karangan.
 * - Tidak ada baris antrean "Kirim" atau "Ditunda" yang dibuat, supaya antrean:proses
 *   tidak pernah mengirim pesan sungguhan ke nomor fiktif.
 *
 * Jalankan: php artisan db:seed --class=DataDemoSprint3Seeder
 */
class DataDemoSprint3Seeder extends Seeder
{
    private const LABEL = 'Data demo';

    private const DEPAN = ['Rina', 'Budi', 'Siti', 'Agus', 'Dewi', 'Hendra', 'Maya', 'Joko', 'Lestari', 'Andi', 'Wulan', 'Fajar', 'Nur', 'Bambang', 'Yuni', 'Eko', 'Sari', 'Dian', 'Rudi', 'Intan', 'Ahmad', 'Putri', 'Slamet', 'Ratna', 'Taufik', 'Ayu', 'Rahmat', 'Fitri', 'Hasan', 'Mega'];
    private const BELAKANG = ['Kusuma', 'Santoso', 'Wijaya', 'Rahayu', 'Pratama', 'Handayani', 'Setiawan', 'Lestari', 'Nugroho', 'Hidayat', 'Permata', 'Saputra', 'Utami', 'Firmansyah', 'Anggraini', 'Susanto', 'Wibowo', 'Maulana', 'Purnama', 'Kurniawan'];
    private const SAPAAN = ['Bu', 'Pak', 'Bunda', 'Ayah', 'Kak'];
    private const KOTA = ['Sragen', 'Sragen', 'Gondang', 'Gondang', 'Sambungmacan', 'Masaran', 'Karanganyar'];

    /** [bobot, program, jenjang, kelas, mapel, pesan[], akhir] */
    private function skenario(): array
    {
        return [
            [14, 'Reguler Matematika SMP', 'SMP', '8', 'Matematika', [
                ['pelanggan', 'Selamat siang, mau tanya biaya bimbel matematika untuk anak saya kelas 8 SMP.'],
                ['ai', 'Halo Ayah/Bunda, program SMP kelas 7-9 berlangsung dua kali seminggu. Biayanya Rp450.000 per bulan untuk satu mata pelajaran, dan tersedia kelas percobaan gratis satu pertemuan. Apakah ingin dijadwalkan trial?'],
                ['pelanggan', 'Boleh, kapan trial terdekat?'],
                ['agen', 'Trial terdekat hari Kamis pukul 16.00 WIB, Bu. Kami catat atas nama putra/putri Ibu ya. Mohon konfirmasi kehadirannya sehari sebelumnya.'],
            ], 'Program SMP kelas 7 dan 9'],
            [12, 'Intensif UTBK-SNBT', 'SMA', '12', 'UTBK', [
                ['pelanggan', 'Halo, info program persiapan UTBK SNBT dong, biayanya berapa ya?'],
                ['ai', 'Program kelas 12 menyiapkan siswa untuk UTBK-SNBT: penalaran umum, literasi, dan matematika, lengkap dengan tryout berkala. Paket lengkapnya Rp1.200.000 per bulan.'],
                ['pelanggan', 'Kalau mau daftar caranya bagaimana?'],
                ['ai', 'Pendaftaran bisa langsung lewat WhatsApp ini. Siapkan nama siswa, jenjang, dan program yang dipilih, lalu admin akan memandu pembayaran biaya pendaftaran Rp100.000 (satu kali).'],
            ], 'Program kelas 12 dan persiapan UTBK-SNBT'],
            [8, 'Calistung SD', 'SD', '2', 'Calistung', [
                ['pelanggan', 'Anak saya kelas 2 SD, belum lancar membaca. Ada kelas calistung?'],
                ['ai', 'Ada, Bu. Program SD kelas 1-3 fokus pada membaca, menulis, berhitung, dan kebiasaan belajar. Biaya Rp300.000 per bulan. Mau dijadwalkan trial gratis?'],
            ], 'Program SD kelas 1-3 (calistung dan dasar)'],
            [7, 'Bahasa Inggris / TOEFL', 'SMA', '11', 'Bahasa Inggris', [
                ['pelanggan', 'Untuk persiapan TOEFL ada kelasnya? Saya kelas 11.'],
                ['ai', 'Ada. Program bahasa Inggris mencakup grammar, speaking, dan persiapan TOEFL, terbuka untuk SMP hingga SMA. Biayanya Rp500.000 per bulan.'],
                ['pelanggan', 'Jadwalnya hari apa saja?'],
                ['agen', 'Kelas TOEFL ada Senin dan Rabu pukul 18.30 WIB. Kalau cocok, bisa ikut trial dulu Senin depan.'],
            ], 'Program bahasa Inggris dan persiapan TOEFL'],
            [6, 'Privat di rumah', 'SMP', '9', 'IPA', [
                ['pelanggan', 'Apakah bisa les privat di rumah untuk kelas 9? Daerah Sambungmacan.'],
                ['ai', 'Bisa, kelas privat tersedia untuk semua jenjang, tatap muka di rumah siswa (area terjangkau) atau online. Biaya Rp180.000 per pertemuan 90 menit untuk SD-SMP.'],
                ['pelanggan', 'Area Sambungmacan termasuk? Soalnya agak jauh.'],
                ['agen', 'Sambungmacan termasuk area layanan kami, Bu. Nanti kami cocokkan tutor terdekat dan jadwalnya.'],
            ], 'Kelas privat di rumah atau online'],
            [6, null, null, null, null, [
                ['pelanggan', 'Kantornya buka sampai jam berapa ya?'],
                ['ai', 'Admin melayani Senin sampai Jumat pukul 09.00-20.00 WIB dan Sabtu pukul 09.00-15.00 WIB.'],
                ['pelanggan', 'Oke terima kasih infonya'],
                ['ai', 'Sama-sama! Kalau ada pertanyaan lain, silakan kirim kapan saja.'],
            ], 'Jam operasional dan kantor admin'],
            [5, 'Kelas SMA 10-11', 'SMA', '10', 'Fisika', [
                ['pelanggan', 'Anak saya kelas 10 kesulitan di fisika, ada kelas khusus fisika?'],
                ['ai', 'Program SMA kelas 10 dan 11 mencakup matematika, fisika, kimia, biologi, dan bahasa Inggris. Biaya Rp550.000 per bulan untuk satu mata pelajaran.'],
            ], 'Program SMA kelas 10 dan 11'],
            [5, null, null, null, null, [
                ['pelanggan', 'Selamat pagi'],
                ['ai', 'Halo, terima kasih sudah menghubungi Bimbel Asentra. Ada yang bisa kami bantu?\n\nAnda bisa menanyakan biaya, jadwal, program, atau cara pendaftaran.'],
            ], null],
            [5, 'Reguler SMP kakak-adik', 'SMP', '7', 'Matematika', [
                ['pelanggan', 'Kalau daftar dua anak sekaligus ada diskon?'],
                ['ai', 'Ada. Siswa kedua dari keluarga yang sama mendapat potongan 10 persen dari biaya bulanan, selama kedua siswa aktif dan tidak dapat digabung dengan promo lain.'],
                ['pelanggan', 'Wah bagus. Anak saya kelas 7 dan kelas 4.'],
                ['agen', 'Baik Bu, kami siapkan penawarannya untuk kelas 7 dan kelas 4 ya. Boleh tahu mata pelajaran yang ingin diambil?'],
            ], 'Skema diskon kakak-beradik'],
            [4, null, 'SMA', '11', null, [
                ['pelanggan', 'Biaya pendaftaran dan buku berapa?'],
                ['ai', 'Biaya pendaftaran Rp100.000 (satu kali). Modul belajar tersedia per semester seharga Rp75.000.'],
            ], 'Biaya pendaftaran dan buku'],
            [3, null, 'SMP', '8', null, [
                ['pelanggan', 'Tutor anak saya sudah dua kali tidak datang tanpa kabar. Ini bagaimana sih, kecewa sekali.'],
                ['ai', 'Mohon maaf atas ketidaknyamanannya. Keluhan Ayah/Bunda sudah kami teruskan ke admin dan akan ditanggapi paling lambat 1 hari kerja.'],
                ['agen', 'Mohon maaf sekali, Bu. Kami sudah cek jadwalnya: tutor berhalangan karena sakit dan pemberitahuannya terlambat. Kelas pengganti kami jadwalkan Sabtu ini tanpa biaya tambahan.'],
                ['pelanggan', 'Baik, terima kasih sudah ditindaklanjuti.'],
            ], 'Cara menyampaikan keluhan, kritik, dan saran'],
            [2, null, null, null, null, [
                ['pelanggan', 'Saya mau bicara dengan admin soal pembayaran yang belum terkonfirmasi.'],
                ['ai', 'Baik, percakapan ini kami teruskan ke admin. Mohon tunggu sebentar ya.'],
                ['agen', 'Selamat siang Pak, mohon kirimkan bukti transfernya. Kami cek dan konfirmasi hari ini.'],
            ], null],
            [2, 'Kelas online', 'SMA', '12', 'Matematika', [
                ['pelanggan', 'Kami tinggal di luar kota, bisa ikut kelas online?'],
                ['ai', 'Bisa. Siswa dapat mengikuti kelas reguler secara online melalui video konferensi dengan jadwal yang sama, dan rekaman materi tersedia untuk diulang.'],
                ['pelanggan', 'Rekamannya bisa diakses berapa lama?'],
                ['agen', 'Rekaman dapat diakses selama siswa aktif mengikuti program, Pak.'],
            ], 'Kelas online dan rekaman materi'],
        ];
    }

    public function run(): void
    {
        $admisi = NomorWhatsapp::where('nomor', '6281200000001')->first();
        $sales = NomorWhatsapp::where('nomor', '6281200000002')->first();
        $dewi = User::where('email', 'dewi@asentra.sch.id')->first();
        $supervisor = User::where('email', 'supervisor@asentra.sch.id')->first();
        $admin = User::where('email', 'admin@asentra.sch.id')->first();

        if (!$admisi || !$sales || !$dewi || !$supervisor || !$admin) {
            $this->command?->error('Jalankan DatabaseSeeder dulu (akun dan nomor demo belum ada).');

            return;
        }

        $this->hapusDataDemoLama();
        mt_srand(20261216); // data sama setiap dijalankan

        $skenario = $this->skenario();
        $bobot = array_sum(array_column($skenario, 0));
        $dipakai = [];
        $nomorKe = 0;
        $skor = app(SkorPrioritas::class);

        for ($h = 29; $h >= 0; $h--) {
            $hari = today()->subDays($h);
            $akhirPekan = $hari->isWeekend();
            $jumlah = $akhirPekan ? mt_rand(2, 4) : mt_rand(6, 11);
            if ($h === 0) {
                $jumlah = mt_rand(5, 8);
            }

            for ($i = 0; $i < $jumlah; $i++) {
                $s = $this->pilih($skenario, $bobot);
                $mulai = $this->waktuAcak($hari);
                if ($mulai->isFuture()) {
                    continue;
                }

                $nomor = mt_rand(1, 100) <= 68 ? $admisi : $sales;
                $telepon = $this->teleponBaru($dipakai, $nomorKe++);
                $nama = $this->namaAcak();

                $this->buatPercakapan($nomor, $telepon, $nama, $s, $mulai, $h, [$dewi, $supervisor]);
            }
        }

        $this->jadikanBelumDibalasHariIni($admisi, $sales);
        $this->buatProspek($skor, [$dewi, $supervisor]);
        $this->buatInsiden($admisi, $sales);
        $this->buatLogAudit($admin, $supervisor, $dewi, $admisi, $sales);

        app(HitungMetrikHarian::class)->untukRentang(30);

        $this->command?->info(sprintf(
            'Data demo dibuat: %d kontak, %d pesan, %d prospek, %d catatan log audit, %d insiden.',
            Kontak::where('label', self::LABEL)->count(),
            PesanWhatsapp::whereHas('percakapan.kontak', fn ($q) => $q->where('label', self::LABEL))->count(),
            Prospek::whereHas('kontak', fn ($q) => $q->where('label', self::LABEL))->count(),
            LogAudit::where('detail', 'like', '%"data_demo":true%')->count(),
            InsidenRisiko::where('deskripsi', 'like', '%[demo]%')->count(),
        ));
    }

    private function hapusDataDemoLama(): void
    {
        $ids = Kontak::where('label', self::LABEL)->pluck('id');

        // Antrean menunjuk pesan lewat nullOnDelete; hapus baris antrean demo secara eksplisit.
        AntreanPesan::whereIn('pesan_whatsapp_id', PesanWhatsapp::whereHas('percakapan', fn ($q) => $q->whereIn('kontak_id', $ids))->select('id'))->delete();
        Prospek::whereIn('kontak_id', $ids)->delete();
        Kontak::whereIn('id', $ids)->delete(); // percakapan dan pesan ikut terhapus (cascade)
        LogAudit::where('detail', 'like', '%"data_demo":true%')->delete();
        InsidenRisiko::where('deskripsi', 'like', '%[demo]%')->delete();
    }

    private function pilih(array $skenario, int $bobot): array
    {
        $r = mt_rand(1, $bobot);
        foreach ($skenario as $s) {
            $r -= $s[0];
            if ($r <= 0) {
                return $s;
            }
        }

        return $skenario[0];
    }

    /** Jam 08-20, paling ramai 13-15 WIB. */
    private function waktuAcak(Carbon $hari): Carbon
    {
        $jam = [8, 9, 9, 10, 10, 11, 11, 12, 12, 13, 13, 13, 14, 14, 14, 15, 15, 16, 16, 17, 18, 19, 20][mt_rand(0, 22)];

        return $hari->copy()->setTime($jam, mt_rand(0, 59), mt_rand(0, 59));
    }

    private function teleponBaru(array &$dipakai, int $urut): string
    {
        $tel = '628120000' . str_pad((string) (1000 + $urut), 4, '0', STR_PAD_LEFT);
        $dipakai[] = $tel;

        return $tel;
    }

    private function namaAcak(): string
    {
        $depan = self::DEPAN[mt_rand(0, count(self::DEPAN) - 1)];
        $belakang = self::BELAKANG[mt_rand(0, count(self::BELAKANG) - 1)];

        return mt_rand(1, 100) <= 55 ? "{$depan} {$belakang}" : self::SAPAAN[mt_rand(0, 4)] . " {$depan}";
    }

    private function buatPercakapan(NomorWhatsapp $nomor, string $telepon, string $nama, array $s, Carbon $mulai, int $umurHari, array $agen): void
    {
        [, $program, $jenjang, $kelas, $mapel, $pesan, $judulArtikel] = $s;

        $kontak = Kontak::create([
            'nama' => $nama, 'nomor_telepon' => $telepon, 'jenjang' => $jenjang, 'kelas' => $kelas, 'mapel' => $mapel,
            'kota' => self::KOTA[mt_rand(0, count(self::KOTA) - 1)], 'sumber' => 'WhatsApp', 'label' => self::LABEL,
        ]);
        $kontak->forceFill(['created_at' => $mulai, 'updated_at' => $mulai])->save();

        $p = Percakapan::create(['nomor_whatsapp_id' => $nomor->id, 'kontak_id' => $kontak->id]);

        $waktu = $mulai->copy();
        $balasPertama = null;
        $adaAgen = false;
        $ai = null;

        foreach ($pesan as $i => [$pengirim, $isi]) {
            $masuk = $pengirim === 'pelanggan';
            if ($i > 0) {
                $waktu = $waktu->copy()->addSeconds($masuk ? mt_rand(40, 900) : ($pengirim === 'ai' ? mt_rand(6, 45) : mt_rand(180, 1500)));
            }
            if ($waktu->isFuture()) {
                break; // percakapan hari ini berhenti di "sekarang"
            }

            $m = PesanWhatsapp::create([
                'percakapan_id' => $p->id, 'arah' => $masuk ? 'masuk' : 'keluar', 'jenis_pengirim' => $pengirim, 'isi' => $isi,
                'status' => $masuk ? 'diterima' : 'terkirim',
                'meta_ai' => $pengirim === 'ai' ? [
                    'untuk_pesan_id' => $p->pesan()->where('arah', 'masuk')->max('id'), 'keputusan' => str_contains($isi, 'diteruskan ke admin') ? 'eskalasi' : 'kirim',
                    'mode' => 'ai', 'keyakinan' => round(mt_rand(66, 93) / 100, 2), 'ambang' => 0.62,
                    'sumber' => ($judulArtikel && !str_contains($isi, 'diteruskan ke admin'))
                        ? [['kode' => 'DEMO', 'judul' => $judulArtikel, 'skor' => round(mt_rand(62, 92) / 100, 2)]] : [],
                ] : null,
            ]);
            $m->forceFill(['created_at' => $waktu, 'updated_at' => $waktu])->save();

            if (!$masuk) {
                $balasPertama ??= (int) $mulai->diffInSeconds($waktu, true);
                $adaAgen = $adaAgen || $pengirim === 'agen';
                $ai = $pengirim === 'ai' ? $m : $ai;

                AntreanPesan::create([
                    'nomor_whatsapp_id' => $nomor->id, 'pesan_whatsapp_id' => $m->id, 'pengirim' => $nomor->label,
                    'penerima' => $kontak->nomor_telepon, 'isi_pesan' => $isi, 'skor_risiko' => 0, 'keputusan' => 'Terkirim',
                    'percobaan' => 1, 'maks_percobaan' => 3, 'jadwal_kirim' => $waktu, 'terkirim_pada' => $waktu->copy()->addSeconds(2),
                ])->forceFill(['created_at' => $waktu, 'updated_at' => $waktu])->save();

                if ($pengirim === 'ai') {
                    $eskalasi = str_contains($isi, 'diteruskan ke admin');
                    $this->audit(null, $eskalasi ? 'Eskalasi AI' : 'Balasan AI',
                        "Percakapan #{$p->id}: " . ($eskalasi ? 'diteruskan ke agen' : 'jawaban dikirim otomatis'),
                        'percakapan', $p->id, $waktu, ['keputusan' => $eskalasi ? 'eskalasi' : 'kirim']);
                } else {
                    $pelaku = $agen[mt_rand(0, 100) < 80 ? 0 : 1];
                    $this->audit($pelaku, 'Balasan agen', "Percakapan #{$p->id}: agen membalas", 'percakapan', $p->id, $waktu);
                }
            }
        }

        $status = match (true) {
            $umurHari >= 3 => 'Selesai',
            $adaAgen => mt_rand(0, 1) ? 'Ditangani Agen' : 'Selesai',
            default => 'Ditangani AI',
        };

        $p->update([
            'status' => $status,
            'agen_id' => $adaAgen ? $agen[0]->id : null,
            'belum_dibaca' => 0,
            'waktu_balas_pertama' => $balasPertama,
            'pesan_terakhir_pada' => $waktu,
        ]);
        $p->forceFill(['created_at' => $mulai, 'updated_at' => $waktu])->save();

        // Menyimpan data prospek sementara di properti agar dipakai buatProspek().
        $this->dataProspek[$kontak->id] = [$program, $mulai, $umurHari];
    }

    /** @var array<int, array{0:?string,1:Carbon,2:int}> */
    private array $dataProspek = [];

    /** Dua percakapan hari ini dibiarkan menunggu balasan supaya "Belum dibalas" tidak nol. */
    private function jadikanBelumDibalasHariIni(NomorWhatsapp $admisi, NomorWhatsapp $sales): void
    {
        $kandidat = Percakapan::whereHas('kontak', fn ($q) => $q->where('label', self::LABEL))
            ->whereDate('created_at', today())->latest('id')->limit(2)->get();

        foreach ($kandidat as $p) {
            $waktu = now()->subMinutes(mt_rand(4, 40));
            $m = PesanWhatsapp::create([
                'percakapan_id' => $p->id, 'arah' => 'masuk', 'jenis_pengirim' => 'pelanggan', 'status' => 'diterima',
                'isi' => ['Kalau pendaftaran gelombang berikutnya kapan dibuka ya?', 'Mohon info jadwal trial minggu ini.'][mt_rand(0, 1)],
            ]);
            $m->forceFill(['created_at' => $waktu, 'updated_at' => $waktu])->save();
            $p->update(['status' => 'Baru', 'belum_dibaca' => 1, 'pesan_terakhir_pada' => $waktu]);
        }
    }

    private function buatProspek(SkorPrioritas $skor, array $agen): void
    {
        $tahap = Prospek::TAHAP;

        foreach ($this->dataProspek as $kontakId => [$program, $mulai, $umur]) {
            if ($program === null) {
                continue; // tanya jam buka / sapaan: bukan prospek berminat
            }

            $akhir = $this->tahapAkhir($umur);
            $prospek = Prospek::create(['kontak_id' => $kontakId, 'tahap' => 'baru', 'skor' => 0, 'program' => $program]);
            $prospek->forceFill(['created_at' => $mulai, 'updated_at' => $mulai])->save();

            $this->audit(null, 'Buat prospek otomatis', "Prospek baru dari pesan WhatsApp", 'prospek', $prospek->id, $mulai);

            // Menyusuri tahap satu per satu supaya riwayat aktivitasnya wajar.
            $urutan = ['baru', 'dihubungi', 'tertarik', 'penawaran', 'daftar'];
            $waktu = $mulai->copy();
            $lama = 'baru';
            $langkah = $akhir === 'batal' ? ['dihubungi', 'batal'] : array_slice($urutan, 1, (int) array_search($akhir, $urutan, true));

            foreach ($langkah as $baru) {
                $waktu = $waktu->copy()->addHours(mt_rand(3, 40));
                if ($waktu->isFuture()) {
                    break;
                }
                $pelaku = $agen[mt_rand(0, 100) < 75 ? 0 : 1];
                $catatan = $this->catatanTahap($baru);

                $a = AktivitasProspek::create([
                    'prospek_id' => $prospek->id, 'user_id' => $pelaku->id, 'jenis' => 'perubahan_tahap',
                    'catatan' => 'Tahap ' . ucfirst($lama) . ' → ' . ucfirst($baru) . '. ' . $catatan, 'waktu' => $waktu,
                ]);
                $a->forceFill(['created_at' => $waktu, 'updated_at' => $waktu])->save();

                $prospek->update(['tahap' => $baru, 'penanggung_jawab' => $prospek->penanggung_jawab ?? $pelaku->id]);
                $this->audit($pelaku, 'Ubah tahap prospek', "Prospek #{$prospek->id}: {$lama} → {$baru}", 'prospek', $prospek->id, $waktu, ['sebelum' => $lama, 'sesudah' => $baru]);
                $lama = $baru;
            }

            if (!in_array($prospek->tahap, ['daftar', 'batal'], true) && mt_rand(0, 100) < 60) {
                $prospek->update(['tindak_lanjut_berikut' => today()->addDays(mt_rand(-1, 4))]);
            }

            $skor->simpan($prospek->fresh());
            $prospek->forceFill(['updated_at' => $waktu])->save();
        }
    }

    private function tahapAkhir(int $umur): string
    {
        $r = mt_rand(1, 100);

        return match (true) {
            $umur <= 1 => $r <= 62 ? 'baru' : ($r <= 90 ? 'dihubungi' : 'tertarik'),
            $umur <= 7 => $r <= 18 ? 'baru' : ($r <= 40 ? 'dihubungi' : ($r <= 66 ? 'tertarik' : ($r <= 82 ? 'penawaran' : ($r <= 94 ? 'daftar' : 'batal')))),
            default => $r <= 8 ? 'baru' : ($r <= 20 ? 'dihubungi' : ($r <= 38 ? 'tertarik' : ($r <= 52 ? 'penawaran' : ($r <= 80 ? 'daftar' : 'batal')))),
        };
    }

    private function catatanTahap(string $tahap): string
    {
        return match ($tahap) {
            'dihubungi' => ['Sudah dihubungi lewat WhatsApp, menunggu respons orang tua.', 'Dihubungi, orang tua minta waktu berdiskusi dulu.'][mt_rand(0, 1)],
            'tertarik' => ['Orang tua tertarik, menanyakan jadwal dan tutor.', 'Tertarik ikut kelas percobaan.'][mt_rand(0, 1)],
            'penawaran' => ['Penawaran paket dan biaya sudah dikirim.', 'Penawaran dikirim, menunggu keputusan.'][mt_rand(0, 1)],
            'daftar' => ['Pembayaran pendaftaran diterima, siswa resmi terdaftar.', 'Menyelesaikan pendaftaran dan memilih jadwal kelas.'][mt_rand(0, 1)],
            default => ['Memilih bimbel lain yang lebih dekat dari rumah.', 'Belum jadi mendaftar, anggaran belum sesuai.'][mt_rand(0, 1)],
        };
    }

    private function buatInsiden(NomorWhatsapp $admisi, NomorWhatsapp $sales): void
    {
        $data = [
            [27, $admisi, 'Sesi terputus', 'Rendah', 'Selesai', 'Sesi WhatsApp nomor Admisi terputus saat jam kerja; ditautkan ulang lewat QR dalam 10 menit.'],
            [21, $sales, 'Pesan gagal terkirim', 'Sedang', 'Selesai', 'Dua pesan balasan ke pelanggan gagal terkirim karena gangguan jaringan gateway; dikirim ulang otomatis.'],
            [14, $admisi, 'Percobaan login gagal berulang', 'Tinggi', 'Selesai', 'Lima percobaan login gagal berturut-turut pada satu akun dalam 3 menit; kata sandi akun direset.'],
            [9, $admisi, 'Lonjakan pesan keluar', 'Sedang', 'Selesai', 'Jumlah pesan keluar per jam mendekati batas; batas per jam disesuaikan di Pengaturan AI.'],
            [4, $sales, 'Pesan ditahan guardrail', 'Tinggi', 'Ditangani', 'Pesan promo dengan isi sama ke banyak penerima ditahan untuk ditinjau; menunggu keputusan supervisor.'],
            [1, $admisi, 'Sesi terputus', 'Rendah', 'Terbuka', 'Sesi WhatsApp terputus sebentar pada malam hari; belum ditautkan ulang.'],
        ];

        foreach ($data as [$hariLalu, $nomor, $jenis, $tingkat, $status, $deskripsi]) {
            $waktu = today()->subDays($hariLalu)->setTime(mt_rand(8, 20), mt_rand(0, 59));
            InsidenRisiko::create([
                'nomor_whatsapp_id' => $nomor->id, 'jenis_insiden' => $jenis, 'tingkat_risiko' => $tingkat,
                'status' => $status, 'deskripsi' => $deskripsi . ' [demo]', 'terjadi_pada' => $waktu,
            ])->forceFill(['created_at' => $waktu, 'updated_at' => $waktu])->save();
        }
    }

    private function buatLogAudit(User $admin, User $supervisor, User $dewi, NomorWhatsapp $admisi, NomorWhatsapp $sales): void
    {
        // Login dan logout pada hari kerja.
        for ($h = 29; $h >= 0; $h--) {
            $hari = today()->subDays($h);
            if ($hari->isWeekend()) {
                continue;
            }
            foreach ([[$dewi, 8, 100], [$supervisor, 9, 70], [$admin, 10, 25]] as [$u, $jam, $peluang]) {
                if (mt_rand(1, 100) > $peluang) {
                    continue;
                }
                $masuk = $hari->copy()->setTime($jam, mt_rand(0, 40), mt_rand(0, 59));
                if ($masuk->isFuture()) {
                    continue;
                }
                $this->audit($u, 'Login', 'Pengguna berhasil masuk.', 'users', $u->id, $masuk);
                $keluar = $hari->copy()->setTime(17, mt_rand(0, 50));
                if (!$keluar->isFuture()) {
                    $this->audit($u, 'Logout', 'Pengguna keluar.', 'users', $u->id, $keluar);
                }
            }
        }

        $this->audit($supervisor, 'Login gagal', 'Percobaan login gagal untuk supervisor@asentra.sch.id', 'users', $supervisor->id, today()->subDays(14)->setTime(9, 3));
        $this->audit(null, 'Login gagal', 'Percobaan login gagal untuk akun tidak dikenal', 'users', null, today()->subDays(14)->setTime(2, 41));

        $peristiwa = [
            [28, $admin, 'Tambah pengguna', 'Akun dewi@asentra.sch.id dibuat dengan peran Agen/CS', 'users', $dewi->id, ['peran' => 'Agen/CS']],
            [28, $admin, 'Ubah pengguna', 'Akun dewi@asentra.sch.id diubah: hak akses nomor', 'users', $dewi->id, ['sebelum' => ['akses' => []], 'sesudah' => ['akses' => ['Admisi Asentra' => 'Balas chat']]]],
            [26, $admin, 'Tambah nomor WhatsApp', 'Nomor Admisi Asentra (6281200000001) ditambahkan', 'nomor_whatsapp', $admisi->id, ['tujuan' => 'Admin']],
            [26, $admin, 'Nomor tersambung', 'Nomor Admisi Asentra tersambung', 'nomor_whatsapp', $admisi->id, []],
            [25, $supervisor, 'Tambah artikel', 'Artikel Jadwal dan biaya SMP kelas 8 ditambahkan', 'artikel_pengetahuan', null, []],
            [24, $supervisor, 'Ubah pengaturan AI', 'Pengaturan AI diubah', 'pengaturan_ai', 1, ['diubah' => ['ambang_keyakinan'], 'sebelum' => '0,58', 'sesudah' => '0,62']],
            [20, $supervisor, 'Ubah artikel', 'Artikel Biaya pendaftaran dan buku diperbarui', 'artikel_pengetahuan', null, ['diubah' => ['isi']]],
            [18, $supervisor, 'Ubah pengaturan AI', 'Pengaturan AI diubah', 'pengaturan_ai', 1, ['diubah' => ['jeda_min', 'jeda_max'], 'sebelum' => '3-8 dtk', 'sesudah' => '4-10 dtk']],
            [14, $admin, 'Ubah pengguna', 'Akun dewi@asentra.sch.id diubah: kata sandi direset', 'users', $dewi->id, ['kata_sandi_diganti' => true]],
            [12, $supervisor, 'Ekspor kontak', 'Ekspor kontak ke CSV', 'kontak', null, []],
            [9, $supervisor, 'Ubah pengaturan AI', 'Pengaturan AI diubah', 'pengaturan_ai', 1, ['diubah' => ['batas_per_jam'], 'sebelum' => '200', 'sesudah' => '120']],
            [7, $admin, 'Nomor terputus', 'Sesi nomor Sales Asentra terputus', 'nomor_whatsapp', $sales->id, []],
            [7, $admin, 'Mulai tautan nomor', 'Penautan ulang nomor Sales Asentra dimulai', 'nomor_whatsapp', $sales->id, []],
            [7, $admin, 'Nomor tersambung', 'Nomor Sales Asentra tersambung', 'nomor_whatsapp', $sales->id, []],
            [4, $supervisor, 'Ubah status antrean', 'Antrean: Ditahan → Kirim (ditinjau)', 'antrean_pesan', null, ['sebelum' => 'Ditahan', 'sesudah' => 'Kirim']],
            [3, $dewi, 'Ubah kontak', 'Kontak diubah: kota, jenjang', 'kontak', null, ['diubah' => ['kota', 'jenjang']]],
            [2, $supervisor, 'Tambah insiden risiko', 'Insiden "Pesan ditahan guardrail" (Tinggi) dicatat manual', 'insiden_risiko', null, []],
            [1, $supervisor, 'Ekspor log audit', 'Ekspor log audit ke CSV', 'log_audit', null, []],
        ];

        foreach ($peristiwa as [$hariLalu, $pelaku, $aksi, $ket, $entitas, $entitasId, $detail]) {
            $this->audit($pelaku, $aksi, $ket, $entitas, $entitasId, today()->subDays($hariLalu)->setTime(mt_rand(9, 16), mt_rand(0, 59), mt_rand(0, 59)), $detail);
        }
    }

    private function audit(?User $pelaku, string $aksi, string $ket, ?string $entitas, ?int $entitasId, Carbon $waktu, array $detail = []): void
    {
        $l = LogAudit::create([
            'user_id' => $pelaku?->id,
            'aksi' => $aksi,
            'entitas' => $entitas,
            'entitas_id' => $entitasId,
            'detail' => array_filter(['keterangan' => $ket, 'pelaku_nama' => $pelaku?->name, 'data_demo' => true] + $detail, fn ($v) => $v !== null && $v !== ''),
            'alamat_ip' => $pelaku ? '192.168.1.' . (10 + $pelaku->id) : null,
        ]);
        $l->forceFill(['created_at' => $waktu, 'updated_at' => $waktu])->save();
    }
}
