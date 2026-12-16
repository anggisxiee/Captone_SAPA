<?php

namespace Database\Seeders;

use App\Models\ArtikelPengetahuan;
use Illuminate\Database\Seeder;

/**
 * Artikel basis pengetahuan DEMO (fiktif) yang lebih lengkap, untuk presentasi dan uji AI
 * sebelum dokumen asli dari mitra tersedia. Semua angka, jadwal, dan kebijakan di sini
 * rekaan dan HARUS diganti dengan data mitra sebelum dipakai sungguhan.
 *
 * Dijalankan terpisah dari seeder bawaan agar basis data produksi tetap dimulai kosong (BR15):
 *   php artisan db:seed --class=ArtikelDemoSeeder
 */
class ArtikelDemoSeeder extends Seeder
{
    public function run(): void
    {
        $artikel = [
            // --- Program per jenjang ---
            ['Program SD kelas 1-3 (calistung dan dasar)', 'program', 'sd,kelas 1,kelas 2,kelas 3,calistung,membaca,berhitung,dasar',
                'Program SD kelas 1-3 fokus pada membaca, menulis, berhitung, dan kebiasaan belajar. Kelas berlangsung Senin dan Rabu pukul 15.30-16.30 WIB dengan maksimal 8 siswa per kelas. Biaya Rp300.000 per bulan.'],
            ['Program SD kelas 4-6 (matematika, IPA, bahasa Indonesia)', 'program', 'sd,kelas 4,kelas 5,kelas 6,matematika,ipa,bahasa indonesia,asesmen',
                'Program SD kelas 4-6 mencakup matematika, IPA, dan bahasa Indonesia, termasuk persiapan asesmen akhir sekolah. Kelas berlangsung Selasa dan Kamis pukul 15.30-17.00 WIB. Biaya Rp350.000 per bulan untuk satu mata pelajaran, tambahan mata pelajaran Rp150.000 per bulan.'],
            ['Program SMP kelas 7 dan 9', 'program', 'smp,kelas 7,kelas 9,matematika,ipa,inggris,persiapan ujian',
                'Program SMP kelas 7 membantu adaptasi materi SMP, sedangkan kelas 9 berfokus pada persiapan ujian akhir dan seleksi SMA. Mata pelajaran tersedia: matematika, IPA, dan bahasa Inggris. Biaya mulai Rp450.000 per bulan untuk satu mata pelajaran.'],
            ['Program SMA kelas 10 dan 11', 'program', 'sma,kelas 10,kelas 11,matematika,fisika,kimia,biologi,peminatan',
                'Program SMA kelas 10 dan 11 mencakup matematika, fisika, kimia, biologi, dan bahasa Inggris. Kelas berlangsung Senin hingga Kamis pukul 16.00-17.30 WIB sesuai mata pelajaran. Biaya mulai Rp550.000 per bulan untuk satu mata pelajaran.'],
            ['Program kelas 12 dan persiapan UTBK-SNBT', 'program', 'sma,kelas 12,utbk,snbt,penalaran,literasi,persiapan kuliah',
                'Program kelas 12 menyiapkan siswa untuk UTBK-SNBT: penalaran umum, literasi, dan matematika, dengan latihan soal mingguan dan pembahasan. Kelas berlangsung Senin, Rabu, Jumat pukul 18.30-20.30 WIB. Biaya Rp1.200.000 per bulan untuk paket lengkap.'],
            ['Program bahasa Inggris dan persiapan TOEFL', 'program', 'inggris,toefl,ielts,speaking,grammar,percakapan',
                'Program bahasa Inggris terbuka untuk pelajar SMP hingga SMA, mencakup grammar, percakapan, dan persiapan TOEFL. Kelas berlangsung Sabtu pukul 09.00-11.00 WIB. Biaya Rp500.000 per bulan.'],
            ['Kelas privat di rumah atau online', 'program', 'privat,private,les privat,online,zoom,guru ke rumah,tatap muka',
                'Kelas privat tersedia untuk semua jenjang, tatap muka di rumah siswa (area terjangkau) atau online. Jadwal disesuaikan dengan siswa. Biaya Rp180.000 per pertemuan 90 menit untuk SD-SMP dan Rp220.000 untuk SMA.'],
            ['Kelas online dan rekaman materi', 'program', 'online,daring,zoom,rekaman,luar kota,jarak jauh',
                'Siswa dapat mengikuti kelas reguler secara online melalui video konferensi dengan jadwal yang sama dengan kelas tatap muka. Rekaman materi tersedia selama 14 hari setelah pertemuan. Biaya sama dengan kelas tatap muka.'],

            // --- Jadwal ---
            ['Jam operasional dan kantor admin', 'jadwal', 'jam buka,operasional,kantor,admin,hari libur,tutup',
                'Admin melayani Senin sampai Jumat pukul 09.00-20.00 WIB dan Sabtu pukul 09.00-15.00 WIB. Hari Minggu dan hari libur nasional tutup. Pesan di luar jam operasional dibalas pada hari kerja berikutnya.'],
            ['Kelas percobaan (trial) gratis', 'jadwal', 'trial,percobaan,coba,gratis,uji coba,kelas contoh',
                'Calon siswa dapat mengikuti satu pertemuan kelas percobaan gratis pada jadwal reguler. Pendaftaran trial dilakukan melalui admin paling lambat satu hari sebelumnya dengan menyebutkan nama, jenjang, kelas, dan mata pelajaran.'],
            ['Jadwal ujian tengah dan akhir semester', 'jadwal', 'ujian,uts,uas,pts,pas,remedial,masa ujian,intensif',
                'Menjelang UTS dan UAS dibuka kelas pendalaman tambahan selama dua minggu tanpa biaya untuk siswa aktif. Jadwal diumumkan admin dua minggu sebelum masa ujian.'],
            ['Periode pendaftaran dan awal kelas', 'jadwal', 'periode,gelombang,mulai,awal,pendaftaran dibuka,tahun ajaran,semester baru',
                'Pendaftaran dibuka sepanjang tahun. Kelas reguler dimulai setiap awal bulan, sedangkan siswa baru yang mendaftar di pertengahan bulan dapat bergabung dengan biaya prorata sesuai sisa pertemuan.'],

            // --- Biaya ---
            ['Biaya pendaftaran dan buku', 'biaya', 'biaya daftar,registrasi,buku,modul,seragam,administrasi',
                'Biaya pendaftaran Rp100.000 satu kali. Modul belajar Rp75.000 per semester. Tidak ada biaya seragam. Biaya pendaftaran gratis pada masa promo.'],
            ['Paket hemat dan promo', 'biaya', 'paket,hemat,promo,diskon,gratis daftar,potongan,murah',
                'Paket dua mata pelajaran mendapat potongan 10 persen dari total biaya bulanan. Pembayaran tiga bulan sekaligus mendapat potongan 5 persen. Promo tidak dapat digabung dengan diskon kakak-beradik.'],
            ['Kebijakan pengembalian dana dan pindah jadwal', 'biaya', 'refund,kembali dana,batal,berhenti,pindah jadwal,ganti jadwal,cuti',
                'Biaya bulanan yang sudah dibayar tidak dapat dikembalikan setelah pertemuan pertama bulan berjalan. Siswa yang berhalangan dapat mengganti jadwal ke kelas lain dengan memberi tahu admin minimal 24 jam sebelumnya, maksimal dua kali per bulan.'],
            ['Denda keterlambatan dan tunggakan', 'biaya', 'denda,telat bayar,tunggakan,jatuh tempo,terlambat,tagihan',
                'Pembayaran bulanan jatuh tempo tanggal 10. Keterlambatan hingga 7 hari tidak dikenai denda. Setelah itu siswa tidak dapat mengikuti kelas sampai pembayaran diselesaikan.'],

            // --- Pendaftaran ---
            ['Langkah pendaftaran siswa baru', 'pendaftaran', 'daftar,pendaftaran,cara daftar,syarat,siswa baru,registrasi,langkah',
                'Langkah pendaftaran: (1) hubungi admin lewat WhatsApp, (2) sebutkan nama siswa, jenjang, kelas, dan mata pelajaran, (3) pilih jadwal atau ikut kelas percobaan, (4) bayar biaya pendaftaran dan bulan pertama, (5) siswa mendapat jadwal dan modul. Tidak diperlukan dokumen khusus.'],
            ['Cara pindah kelas atau menambah mata pelajaran', 'pendaftaran', 'pindah kelas,tambah mapel,ganti program,naik kelas,upgrade',
                'Siswa dapat menambah mata pelajaran atau pindah program kapan saja dengan menghubungi admin. Perubahan berlaku pada pertemuan berikutnya dan biaya dihitung prorata.'],
            ['Pendaftaran tryout SNBT dan jadwal tryout', 'pendaftaran', 'tryout,snbt,utbk,simulasi,try out,ujian coba',
                'Tryout SNBT diadakan setiap akhir bulan dan terbuka untuk siswa umum. Biaya Rp75.000 per sesi untuk umum dan gratis untuk siswa aktif program kelas 12. Hasil dan pembahasan diberikan pada pertemuan berikutnya.'],

            // --- Fasilitas ---
            ['Tutor dan pengajar', 'fasilitas', 'tutor,guru,pengajar,mentor,kualifikasi,pengalaman,lulusan',
                'Tutor adalah mahasiswa dan lulusan perguruan tinggi negeri yang lolos seleksi materi dan simulasi mengajar. Setiap tutor mendapat pelatihan metode belajar sebelum mengajar.'],
            ['Laporan perkembangan belajar', 'fasilitas', 'laporan,rapor,nilai,perkembangan,progres,evaluasi,orang tua',
                'Orang tua menerima laporan perkembangan belajar setiap bulan melalui WhatsApp, berisi kehadiran, hasil latihan, dan catatan tutor. Konsultasi dengan tutor dapat dijadwalkan lewat admin.'],
            ['Lokasi dan akses', 'fasilitas', 'lokasi,alamat,tempat,parkir,dekat,akses,transportasi,peta',
                'Alamat lengkap dan tautan peta lokasi dikirim oleh admin saat pendaftaran. Tersedia area parkir motor dan ruang tunggu orang tua.'],
            ['Cara menyampaikan keluhan, kritik, dan saran', 'fasilitas', 'keluhan,kritik,saran,masukan,tidak puas,kecewa,pengaduan,masalah,kendala,tanggapan',
                'Keluhan, kritik, dan saran dapat disampaikan langsung lewat WhatsApp ini. Mohon sertakan nama siswa, program atau kelas, tanggal kejadian, dan uraian singkat masalahnya. Admin menanggapi paling lambat 1 hari kerja pada jam operasional, dan keluhan yang menyangkut tutor atau pembelajaran diteruskan ke koordinator akademik.'],
            ['Tutor berhalangan hadir dan kelas pengganti', 'jadwal', 'tutor tidak hadir,tutor telat,tutor absen,guru tidak datang,kelas kosong,kelas batal,pengganti,tutor pengganti,kelas diganti',
                'Jika tutor berhalangan hadir, bimbel menyediakan tutor pengganti pada jam yang sama atau jadwal pengganti dalam 7 hari tanpa biaya tambahan. Orang tua diberi tahu melalui WhatsApp sebelum kelas dimulai. Jika tutor belum hadir 15 menit setelah kelas seharusnya dimulai, silakan hubungi kami lewat WhatsApp ini.'],
            ['Protokol kesehatan dan keamanan siswa', 'fasilitas', 'aman,keamanan,sakit,izin,jemput,kesehatan,antar jemput',
                'Siswa yang sakit sebaiknya izin melalui admin agar dapat mengganti jadwal. Siswa diserahkan kembali hanya kepada orang tua atau wali yang terdaftar.'],
        ];

        foreach ($artikel as [$judul, $kategori, $label, $isi]) {
            ArtikelPengetahuan::updateOrCreate(
                ['judul' => $judul],
                ['kategori' => $kategori, 'aktif' => true, 'label' => $label, 'isi' => $isi]
            );
        }
    }
}
