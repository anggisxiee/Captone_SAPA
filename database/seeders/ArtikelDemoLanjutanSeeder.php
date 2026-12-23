<?php

namespace Database\Seeders;

use App\Models\ArtikelPengetahuan;
use Illuminate\Database\Seeder;

/**
 * Artikel basis pengetahuan DEMO (fiktif) tahap kedua: melengkapi ArtikelDemoSeeder agar
 * AI dapat menjawab lebih banyak pertanyaan nyata calon pelanggan (program, jadwal, biaya,
 * pendaftaran, fasilitas, kebijakan). Semua angka, jadwal, nama, dan kebijakan REKAAN dan
 * harus diganti dengan data mitra sebelum dipakai sungguhan. Konsisten dengan angka di
 * DatabaseSeeder dan ArtikelDemoSeeder (jalankan keduanya lebih dulu).
 *
 *   php artisan db:seed --class=ArtikelDemoLanjutanSeeder
 *
 * Kolom label berisi sinonim dan bahasa sehari-hari karena pencarian FTS5 tanpa stemming.
 * Batas label 255 karakter.
 */
class ArtikelDemoLanjutanSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->artikel() as [$judul, $kategori, $label, $isi]) {
            ArtikelPengetahuan::updateOrCreate(
                ['judul' => $judul],
                ['kategori' => $kategori, 'aktif' => true, 'label' => mb_substr($label, 0, 255), 'isi' => $isi]
            );
        }
    }

    /** @return array<int, array{0:string,1:string,2:string,3:string}> */
    private function artikel(): array
    {
        return [
            // ===================== PROGRAM =====================
            ['Mata pelajaran yang tersedia per jenjang', 'program', 'mapel,mata pelajaran,pelajaran apa saja,tersedia,daftar mapel,pilihan pelajaran,les apa saja,ada les apa,les apa untuk smp,les apa untuk sma,les apa untuk sd,mapel smp,mapel sma,mapel sd',
                'SD: calistung (kelas 1-3), matematika, IPA, dan bahasa Indonesia (kelas 4-6). SMP: matematika, IPA, dan bahasa Inggris. SMA: matematika, fisika, kimia, biologi, bahasa Inggris, serta ekonomi, geografi, sosiologi, dan sejarah untuk peminatan IPS. Kelas 12: UTBK-SNBT (Saintek dan Soshum).'],
            ['Kurikulum yang diikuti', 'program', 'kurikulum,kurikulum merdeka,k13,kurtilas,sesuai sekolah,materi sekolah,silabus',
                'Materi mengikuti kurikulum sekolah siswa, baik Kurikulum Merdeka maupun Kurikulum 2013. Tutor menyesuaikan urutan bahasan dengan jadwal ujian di sekolah dan membawa buku paket yang dipakai siswa. Orang tua cukup menyebutkan nama sekolah saat mendaftar.'],
            ['Program SMP kelas 8', 'program', 'smp,kelas 8,delapan,matematika,ipa,inggris,reguler smp,les smp',
                'Program SMP kelas 8 tersedia untuk matematika, IPA, dan bahasa Inggris. Matematika berlangsung Selasa dan Kamis pukul 16.00-17.30 WIB; IPA dan bahasa Inggris mengikuti jadwal kelas SMP yang berjalan. Biaya mulai Rp450.000 per bulan per mata pelajaran.'],
            ['Persiapan masuk SMP (kelas 6 SD)', 'program', 'masuk smp,seleksi smp,smp negeri,kelas 6,lulus sd,persiapan smp,asesmen akhir',
                'Kelas 6 memperoleh pendalaman matematika, IPA, dan bahasa Indonesia untuk asesmen akhir sekolah serta persiapan seleksi masuk SMP. Latihan soal dilakukan setiap minggu dan ada tryout internal setiap dua bulan. Biaya Rp350.000 per bulan untuk satu mata pelajaran.'],
            ['Persiapan masuk SMA dan SMK (kelas 9)', 'program', 'masuk sma,sma favorit,masuk sma favorit,sma negeri,smk negeri,smk,ppdb,zonasi,seleksi sma,kelas 9,persiapan ujian,lulus smp',
                'Kelas 9 fokus pada ujian akhir sekolah dan seleksi masuk SMA/SMK: matematika, IPA, dan bahasa Inggris dengan simulasi soal setiap bulan. Kelas berlangsung Senin, Rabu, dan Jumat pukul 16.00-17.30 WIB. Biaya mulai Rp450.000 per bulan per mata pelajaran.'],
            ['Program SMP kelas 7', 'program', 'kelas 7,tujuh,smp baru,adaptasi smp,kelas satu smp',
                'Kelas 7 membantu siswa baru SMP beradaptasi dengan materi dan cara belajar SMP. Kelas berlangsung Senin dan Rabu pukul 16.00-17.30 WIB untuk matematika, IPA, dan bahasa Inggris. Biaya mulai Rp450.000 per bulan per mata pelajaran.'],
            ['Persiapan olimpiade sains (OSN)', 'program', 'olimpiade,osn,kompetisi,lomba,olimpiade matematika,olimpiade ipa,siswa berprestasi,pengayaan',
                'Kelas persiapan olimpiade untuk matematika dan IPA (SMP dan SMA) berlangsung Sabtu pukul 13.00-15.00 WIB dengan tutor berpengalaman lomba. Peserta diseleksi lewat tes singkat gratis. Biaya Rp600.000 per bulan, maksimal 10 siswa per kelas.'],
            ['Program matematika dan bahasa Inggris untuk SMK', 'program', 'smk,kejuruan,matematika smk,inggris smk,ujian kompetensi,siswa smk',
                'Siswa SMK dapat mengikuti kelas matematika dan bahasa Inggris dengan materi disesuaikan jurusan di sekolah. Jadwal mengikuti kelas SMA reguler, Senin sampai Kamis pukul 16.00-17.30 WIB. Biaya mulai Rp550.000 per bulan per mata pelajaran.'],
            ['Peminatan IPS di SMA (ekonomi, geografi, sosiologi, sejarah)', 'program', 'ips,soshum,ekonomi,geografi,sosiologi,sejarah,peminatan ips,jurusan ips',
                'Siswa peminatan IPS dapat memilih ekonomi, geografi, sosiologi, atau sejarah. Kelas berlangsung Selasa dan Kamis pukul 16.00-17.30 WIB dengan latihan soal bertahap. Biaya Rp550.000 per bulan per mata pelajaran.'],
            ['UTBK-SNBT jalur Saintek dan Soshum', 'program', 'saintek,soshum,jalur,utbk,snbt,jurusan,kedokteran,teknik,ekonomi,pilih jalur',
                'Program UTBK-SNBT tersedia untuk Saintek dan Soshum. Keduanya mencakup penalaran umum, literasi, dan matematika; Saintek menambah pendalaman fisika, kimia, dan biologi, Soshum menambah ekonomi, geografi, dan sosiologi. Biaya Rp1.200.000 per bulan untuk paket lengkap.'],
            ['Konsultasi pemilihan jurusan dan kampus', 'program', 'konsultasi jurusan,pilih jurusan,pilih kampus,bimbingan karier,ptn,kuliah,jurusan kuliah,konseling',
                'Siswa kelas 12 mendapat sesi konsultasi pemilihan jurusan dan kampus bersama koordinator akademik, gratis untuk siswa aktif program kelas 12. Sesi berlangsung 30 menit dan dijadwalkan lewat admin. Siswa umum dapat mengikuti dengan biaya Rp50.000 per sesi.'],
            ['Program persiapan masuk SD (TK B)', 'program', 'tk,tk b,masuk sd,paud,prasekolah,anak kecil,belum sd,persiapan sd,calistung tk',
                'Kelas persiapan masuk SD untuk anak TK B berlangsung Sabtu pukul 08.30-09.30 WIB dengan metode bermain: mengenal huruf, angka, dan kebiasaan belajar. Maksimal 6 anak per kelas dan orang tua boleh menunggu di ruang tunggu. Biaya Rp250.000 per bulan.'],
            ['Program yang belum tersedia', 'program', 'mandarin,jepang,coding,programming,musik,kuliah,mahasiswa,belum ada,tidak ada,tersedia,prakerja,bahasa korea',
                'Saat ini kami belum membuka kelas bahasa Mandarin, Jepang, atau Korea, kelas coding, kelas musik, maupun bimbingan mahasiswa dan kelas persiapan CPNS. Untuk kebutuhan di luar daftar program kami, silakan hubungi admin; permintaan yang banyak akan kami pertimbangkan untuk dibuka.'],
            ['Kelas semi privat (kelompok kecil)', 'program', 'semi privat,semiprivat,kelompok kecil,grup kecil,teman,berdua,bertiga,kelas kecil',
                'Kelas semi privat diikuti 3-4 siswa dengan jenjang dan mata pelajaran yang sama, dengan jadwal yang disepakati bersama. Biaya Rp90.000 per siswa per pertemuan 90 menit untuk SD-SMP dan Rp110.000 untuk SMA. Cocok untuk teman sekelas yang ingin belajar bersama.'],
            ['Perbedaan kelas reguler, semi privat, dan privat', 'program', 'beda,perbedaan,pilih,reguler atau privat,mana yang cocok,bedanya,lebih baik,rekomendasi',
                'Kelas reguler (maks. 12 siswa) paling hemat dan mengikuti jadwal tetap. Semi privat (3-4 siswa) lebih fokus dengan jadwal fleksibel. Privat (1 siswa) paling personal dan cocok untuk siswa yang tertinggal atau menargetkan hal khusus. Admin dapat membantu memilih sesuai kebutuhan anak.'],
            ['Kelas remedial dan penguatan dasar', 'program', 'remedial,tertinggal,nilai jelek,lemah,kesulitan,nilai rendah,perbaikan,dasar,belum paham,ketinggalan pelajaran',
                'Untuk siswa yang tertinggal materi tersedia kelas penguatan dasar dalam kelompok kecil atau privat. Tutor memulai dari tes diagnostik untuk menemukan bagian yang belum dikuasai, lalu menyusun latihan bertahap. Biaya mengikuti kelas semi privat atau privat.'],
            ['Program bahasa Indonesia dan literasi', 'program', 'bahasa indonesia,literasi,menulis,esai,membaca,teks,pemahaman bacaan,sastra',
                'Kelas bahasa Indonesia untuk SD kelas 4-6, SMP, dan SMA melatih pemahaman bacaan, menulis teks dan esai, serta tata bahasa. Berlangsung Rabu pukul 16.00-17.30 WIB. Biaya Rp350.000 (SD), Rp450.000 (SMP), dan Rp550.000 (SMA) per bulan.'],
            ['Program libur sekolah', 'program', 'libur,liburan,libur semester,libur sekolah,kelas libur,intensif libur,bootcamp,libur panjang',
                'Pada libur semester (Juni-Juli dan Desember-Januari) tersedia kelas intensif dua minggu untuk pengayaan dan persiapan semester baru. Kelas berlangsung Senin sampai Jumat pukul 09.00-11.00 WIB. Biaya Rp400.000 per mata pelajaran, terbuka juga untuk siswa non-reguler.'],
            ['Siswa dengan kebutuhan belajar khusus', 'program', 'abk,kebutuhan khusus,disleksia,adhd,autis,sulit fokus,inklusi,pendamping khusus,siswa istimewa',
                'Siswa dengan kebutuhan belajar khusus dapat diterima melalui kelas privat dengan tutor pendamping. Mohon sampaikan kondisi anak kepada admin saat mendaftar agar kami mencocokkan tutor dan metode yang sesuai. Kami tidak memberikan diagnosis; untuk itu silakan berkonsultasi dengan psikolog atau dokter anak.'],
            ['Kelas pengayaan untuk siswa berprestasi', 'program', 'pengayaan,akselerasi,siswa pintar,lanjutan,advance,tantangan,materi lebih,percepatan',
                'Siswa yang sudah menguasai materi sekolah dapat mengikuti kelas pengayaan dengan soal tingkat lanjut dan materi percepatan. Penempatan ditentukan lewat tes penempatan gratis. Biaya sama dengan kelas reguler pada jenjangnya.'],

            // ===================== JADWAL =====================
            ['Jadwal kelas SMP kelas 7 dan kelas 9', 'jadwal', 'jadwal smp,kelas 7,kelas 9,hari,jam belajar,jadwal reguler,jam berapa',
                'Kelas 7 berlangsung Senin dan Rabu pukul 16.00-17.30 WIB. Kelas 9 berlangsung Senin, Rabu, dan Jumat pukul 16.00-17.30 WIB. Kelas 8 berlangsung Selasa dan Kamis dengan jam yang sama.'],
            ['Jadwal kelas SMA per mata pelajaran', 'jadwal', 'jadwal sma,fisika,kimia,biologi,matematika sma,hari apa,jam berapa,kelas 10,kelas 11',
                'Matematika SMA: Senin dan Rabu. Fisika: Selasa dan Kamis. Kimia: Senin dan Kamis. Biologi: Selasa dan Rabu. Semua pukul 16.00-17.30 WIB. Bahasa Inggris SMA berlangsung Sabtu pukul 09.00-11.00 WIB.'],
            ['Durasi dan jumlah pertemuan per bulan', 'jadwal', 'durasi,berapa lama,berapa kali,pertemuan,seminggu,lama belajar,jumlah pertemuan,per minggu',
                'Satu pertemuan reguler berlangsung 90 menit (SD kelas 1-3: 60 menit), dua kali seminggu per mata pelajaran, sehingga sekitar 8 pertemuan per bulan. Program intensif UTBK tiga kali seminggu pukul 18.30-20.30 WIB.'],
            ['Hari libur dan libur akhir tahun', 'jadwal', 'libur,hari libur,libur nasional,lebaran,natal,tahun baru,tutup,kelas libur,tanggal merah',
                'Kelas dan kantor tutup pada hari libur nasional. Libur akhir tahun berlangsung 24 Desember sampai 2 Januari dan libur Lebaran mengikuti pengumuman, biasanya sekitar satu minggu. Pertemuan yang jatuh pada hari libur diganti dengan jadwal pengganti tanpa biaya tambahan.'],
            ['Izin tidak masuk dan absensi', 'jadwal', 'izin,absen,tidak masuk,sakit,berhalangan,absensi,ketinggalan,tidak hadir,alpha,cuti sehari',
                'Orang tua cukup memberi tahu admin melalui WhatsApp sebelum kelas dimulai bila siswa tidak dapat hadir. Siswa dapat mengganti ke kelas lain pada minggu yang sama (maksimal dua kali per bulan, pemberitahuan minimal 24 jam sebelumnya). Absensi dilaporkan di laporan bulanan.'],
            ['Siswa datang terlambat', 'jadwal', 'terlambat,telat,datang telat,telat masuk,jam masuk,toleransi',
                'Siswa yang terlambat tetap boleh masuk kelas, tetapi tutor tidak mengulang materi yang sudah dibahas. Bila terlambat lebih dari 30 menit, mohon konfirmasi ke admin agar dapat dijadwalkan sesi ulang sesuai ketersediaan.'],
            ['Cuti belajar sementara', 'jadwal', 'cuti,bisa cuti,cuti dulu,cuti sebulan,cuti belajar,berhenti sementara,jeda,libur belajar,stop dulu,pause,vakum,tidak lanjut bulan ini',
                'Siswa dapat cuti maksimal 1 bulan tanpa biaya dengan konfirmasi ke admin sebelum tanggal 25 bulan sebelumnya. Tempat di kelas tidak dijamin selama cuti, tetapi siswa mendapat prioritas bergabung kembali. Cuti lebih dari 1 bulan dianggap berhenti.'],
            ['Kelas saat cuaca buruk atau keadaan darurat', 'jadwal', 'hujan,banjir,cuaca,darurat,kelas dialihkan,bencana,macet,demo,listrik padam',
                'Saat cuaca buruk atau keadaan darurat, kelas tatap muka dapat dialihkan menjadi kelas online pada jam yang sama. Pemberitahuan dikirim lewat WhatsApp sebelum kelas dimulai, dan rekaman materi tersedia selama 14 hari.'],
            ['Jadwal konsultasi dengan tutor dan koordinator akademik', 'jadwal', 'konsultasi,bicara dengan tutor,ketemu tutor,koordinator,diskusi,tanya tutor,perkembangan anak,janji temu,orang tua bertemu',
                'Konsultasi orang tua dengan tutor atau koordinator akademik dijadwalkan lewat admin, setiap Rabu pukul 16.00-18.00 WIB atau Sabtu pukul 10.00-12.00 WIB, selama 20-30 menit tatap muka atau lewat telepon. Gratis untuk siswa aktif.'],
            ['Jadwal pembagian laporan dan evaluasi bulanan', 'jadwal', 'laporan bulanan,evaluasi,kapan laporan,rapor bimbel,hasil belajar,ulangan bulanan,tanggal laporan',
                'Ulangan evaluasi diadakan pada minggu terakhir setiap bulan, dan laporan perkembangan dikirim ke WhatsApp orang tua paling lambat tanggal 5 bulan berikutnya.'],
            ['Jam belajar paling ramai dan pilihan sesi', 'jadwal', 'sesi,pagi,siang,sore,malam,weekend,sabtu,minggu,hari minggu,jam fleksibel,pilihan jam',
                'Kelas reguler berlangsung sore hari (16.00-17.30 WIB) dan kelas UTBK malam (18.30-20.30 WIB). Sabtu tersedia kelas bahasa Inggris, olimpiade, dan kelas intensif. Hari Minggu tidak ada kelas; untuk jam di luar itu, silakan pilih kelas semi privat atau privat.'],
            ['Pertemuan pengganti bila kelas diundur', 'jadwal', 'kelas diundur,diganti,jadwal berubah,pengganti,reschedule,pindah jadwal,ganti jam,kelas dipindah',
                'Jika jadwal kelas berubah dari pihak kami, pertemuan pengganti dijadwalkan dalam 7 hari tanpa biaya tambahan. Perubahan diumumkan lewat WhatsApp minimal sehari sebelumnya, kecuali keadaan mendesak.'],

            // ===================== BIAYA =====================
            ['Ringkasan biaya semua program', 'biaya', 'biaya,harga,tarif,berapa,daftar harga,price list,biaya bulanan,spp,rincian biaya,termurah,paket harga',
                'Biaya per bulan: SD kelas 1-3 Rp300.000; SD kelas 4-6 Rp350.000 (tambahan mata pelajaran Rp150.000); SMP mulai Rp450.000; SMA mulai Rp550.000; bahasa Inggris Rp500.000; UTBK-SNBT Rp1.200.000. Privat Rp180.000-Rp220.000 per pertemuan. Biaya pendaftaran Rp100.000 satu kali.'],
            ['Metode pembayaran', 'biaya', 'bayar,metode bayar,transfer,qris,tunai,gopay,ovo,dana,e-wallet,rekening,cara bayar,virtual account',
                'Pembayaran dapat melalui transfer bank ke rekening resmi bimbel, QRIS, atau tunai di kantor admin pada jam operasional. Nomor rekening dikirim admin saat pendaftaran; mohon tidak mentransfer ke nomor lain yang mengaku dari kami.'],
            ['Bukti pembayaran dan kuitansi', 'biaya', 'bukti bayar,kuitansi,invoice,tanda terima,struk,konfirmasi pembayaran,sudah transfer,bukti transfer',
                'Setelah transfer, kirim bukti pembayaran ke admin lewat WhatsApp beserta nama siswa. Konfirmasi dan kuitansi digital dikirim paling lambat 1 hari kerja. Kuitansi cetak tersedia di kantor admin atas permintaan.'],
            ['Contoh perhitungan biaya prorata', 'biaya', 'prorata,pertengahan bulan,masuk tengah bulan,bayar sebagian,hitungan biaya,biaya setengah bulan,gabung telat',
                'Siswa yang bergabung di pertengahan bulan membayar sesuai sisa pertemuan. Contoh: kelas Rp450.000 per bulan dengan 8 pertemuan dan siswa bergabung pada pertemuan ke-5, maka biaya bulan itu 4 pertemuan, yaitu Rp225.000. Admin menghitung sesuai jadwal kelas.'],
            ['Beasiswa dan keringanan biaya', 'biaya', 'beasiswa,keringanan,gratis,potongan,kurang mampu,dhuafa,yatim,prestasi,subsidi,bantuan biaya,murah',
                'Tersedia beasiswa terbatas setiap semester: potongan 25 persen untuk siswa yatim atau dari keluarga kurang mampu dengan surat keterangan, dan potongan 10 persen selama 3 bulan untuk siswa peringkat 3 besar di kelasnya. Kuota terbatas dan ditetapkan oleh pengelola; pengajuan lewat admin.'],
            ['Biaya kelas privat dan paket pertemuan', 'biaya', 'privat,biaya privat,paket privat,per pertemuan,paket 8,les privat harga,harga privat',
                'Biaya privat Rp180.000 per pertemuan 90 menit untuk SD-SMP dan Rp220.000 untuk SMA. Paket 8 pertemuan mendapat potongan 5 persen dan harus dipakai dalam 2 bulan.'],
            ['Cuti, berhenti, dan biaya yang sudah dibayar', 'biaya', 'berhenti,keluar,mengundurkan diri,stop,tidak lanjut,uang kembali,dana kembali,sisa biaya,biaya hangus',
                'Siswa yang berhenti cukup memberi tahu admin sebelum tanggal 25 agar tidak ditagih bulan berikutnya. Biaya bulan berjalan tidak dikembalikan setelah pertemuan pertama, dan biaya pendaftaran tidak dikembalikan.'],
            ['Kenaikan biaya dan perubahan tarif', 'biaya', 'naik harga,kenaikan,tarif berubah,harga naik,biaya naik,tahun ajaran baru,update harga',
                'Tarif dapat disesuaikan pada awal tahun ajaran. Perubahan diumumkan kepada orang tua minimal 30 hari sebelumnya, dan siswa aktif tetap memakai tarif lama sampai akhir bulan berjalan.'],
            ['Biaya program intensif UTBK dan yang termasuk', 'biaya', 'biaya utbk,harga utbk,paket utbk,termasuk apa,isi paket,modul utbk,tryout utbk,biaya snbt',
                'Paket UTBK-SNBT Rp1.200.000 per bulan sudah termasuk kelas tiga kali seminggu, modul latihan, tryout bulanan (gratis untuk siswa program), dan sesi konsultasi jurusan. Cicilan dua kali per bulan tersedia dengan persetujuan admin.'],
            ['Biaya tambahan di luar biaya bulanan', 'biaya', 'biaya lain,biaya tambahan,biaya tersembunyi,selain spp,tambahan,iuran,hidden cost,apa lagi biaya',
                'Selain biaya bulanan hanya ada biaya pendaftaran Rp100.000 (satu kali) dan modul Rp75.000 per semester. Tidak ada biaya seragam, iuran kegiatan, atau biaya tersembunyi lain. Tryout SNBT untuk umum Rp75.000 per sesi.'],
            ['Pembayaran untuk beberapa anak sekaligus', 'biaya', 'dua anak,anak kedua,kakak adik,beberapa anak,saudara,bayar bersamaan,tiga anak,keluarga',
                'Orang tua dengan lebih dari satu anak dapat membayar sekaligus dalam satu bukti transfer. Anak kedua mendapat potongan 10 persen sesuai skema kakak-beradik, yang tidak dapat digabung dengan promo lain.'],
            ['Pembayaran tiga bulan sekaligus', 'biaya', 'tiga bulan,bayar muka,bayar sekaligus,paket tiga bulan,lunas,bayar di muka,hemat,diskon bayar',
                'Pembayaran tiga bulan sekaligus mendapat potongan 5 persen dari total biaya bulanan. Potongan tidak dapat digabung dengan skema kakak-beradik; yang berlaku adalah potongan terbesar.'],

            // ===================== PENDAFTARAN =====================
            ['Cara mendaftar online lewat WhatsApp', 'pendaftaran', 'daftar online,mendaftar,pendaftaran online,cara daftar,whatsapp,tanpa datang,jarak jauh,daftar dari rumah,gabung',
                'Pendaftaran bisa dilakukan sepenuhnya lewat WhatsApp: kirim nama siswa, jenjang, kelas, sekolah, dan mata pelajaran, lalu pilih jadwal. Bukti pembayaran dikirim lewat chat dan jadwal beserta modul dikirim setelahnya. Datang langsung ke kantor juga dapat dilakukan pada jam operasional.'],
            ['Data yang diperlukan saat mendaftar', 'pendaftaran', 'syarat,persyaratan,dokumen,data,perlu bawa apa,berkas,identitas,kk,rapor,syarat daftar',
                'Cukup nama lengkap siswa, jenjang dan kelas, nama sekolah, mata pelajaran yang dipilih, serta nama dan nomor WhatsApp orang tua. Tidak perlu dokumen fisik seperti rapor atau kartu keluarga.'],
            ['Tes penempatan (placement test)', 'pendaftaran', 'tes,placement test,tes penempatan,tes masuk,seleksi,ujian masuk,tes kemampuan,diagnostik,tes awal',
                'Siswa SMP dan SMA dapat mengikuti tes penempatan gratis (30-45 menit) untuk menentukan level kelas yang tepat. Tes bukan seleksi masuk; semua siswa diterima. Hasilnya dibahas dengan orang tua oleh koordinator akademik.'],
            ['Usia dan syarat minimal setiap program', 'pendaftaran', 'usia,umur,minimal,batas usia,syarat usia,berapa tahun,anak umur,kelas berapa boleh',
                'SD kelas 1 minimal berusia 6 tahun. Kelas persiapan SD (TK B) untuk anak 5-6 tahun. Program lainnya mengikuti jenjang sekolah siswa; tidak ada batas usia atas, termasuk lulusan SMA yang mempersiapkan UTBK.'],
            ['Daftar tunggu bila kelas penuh', 'pendaftaran', 'penuh,kuota,daftar tunggu,waiting list,kelas full,tidak ada tempat,antri,kapasitas',
                'Jika kelas yang diminta penuh, siswa dapat masuk daftar tunggu dan dihubungi begitu ada tempat, atau dialihkan ke jadwal lain dan kelas semi privat. Kapasitas reguler maksimal 12 siswa per kelas.'],
            ['Pindah dari bimbel lain', 'pendaftaran', 'pindah bimbel,dari bimbel lain,pindahan,ganti bimbel,transfer,pindah tempat les,pindahan siswa',
                'Siswa pindahan diterima kapan saja dan dapat membawa catatan belajar dari bimbel sebelumnya agar tutor menyesuaikan materi. Tes penempatan gratis disarankan untuk menentukan kelas yang tepat.'],
            ['Daftar ulang dan perpanjangan program', 'pendaftaran', 'daftar ulang,perpanjang,lanjut,semester baru,naik kelas,lanjut bulan depan,registrasi ulang,tahun ajaran baru',
                'Siswa aktif otomatis berlanjut setiap bulan selama pembayaran dilakukan sebelum tanggal 10. Pada pergantian tahun ajaran, admin menghubungi orang tua untuk menyesuaikan jenjang dan jadwal. Tidak ada biaya pendaftaran ulang bagi siswa aktif.'],
            ['Pendaftaran kelas privat', 'pendaftaran', 'daftar privat,mulai privat,pesan privat,booking privat,guru privat,cari tutor,tutor privat,les di rumah',
                'Untuk kelas privat, sebutkan jenjang, mata pelajaran, alamat atau pilihan online, dan jadwal yang diinginkan. Kami mencarikan tutor yang cocok dalam 1-3 hari kerja; sesi pertama dapat berupa percobaan sebelum paket diambil.'],
            ['Area layanan kelas privat di rumah', 'pendaftaran', 'area,wilayah,jangkauan,gondang,sragen,sambungmacan,masaran,luar kota,alamat rumah,daerah',
                'Privat tatap muka melayani Kecamatan Gondang, Sragen kota, dan kecamatan sekitarnya seperti Sambungmacan dan Masaran. Di luar area tersebut tersedia kelas privat online dengan biaya sama. Untuk area tertentu dapat dikenakan biaya transport tutor, yang disampaikan di awal.'],
            ['Brosur dan katalog program', 'pendaftaran', 'brosur,katalog,pamflet,leaflet,informasi lengkap,flyer,file program,kirim info,profil bimbel',
                'Brosur program dan daftar biaya dalam format PDF dapat dikirim admin lewat WhatsApp. Cukup sebutkan jenjang yang diminati agar brosur yang dikirim sesuai.'],
            ['Pembatalan pendaftaran sebelum kelas dimulai', 'pendaftaran', 'batal daftar,pembatalan,tidak jadi,cancel,batalkan,salah pilih,ubah pendaftaran,tidak jadi ikut',
                'Pendaftaran dapat dibatalkan sebelum pertemuan pertama; biaya bulanan dikembalikan penuh, sedangkan biaya pendaftaran Rp100.000 tidak dikembalikan.'],
            ['Pendaftaran kelas online', 'pendaftaran', 'daftar online kelas,kelas zoom,link zoom,link kelas,google meet,gabung kelas online,aplikasi online,online',
                'Siswa kelas online mendaftar dengan cara yang sama. Tautan kelas video dikirim ke WhatsApp orang tua sehari sebelum pertemuan pertama; siswa membutuhkan koneksi internet stabil dan perangkat dengan kamera dan mikrofon.'],

            // ===================== FASILITAS =====================
            ['Ruang belajar mandiri', 'fasilitas', 'belajar mandiri,ruang belajar,self study,belajar sendiri,tempat belajar,perpustakaan,jam buka ruang,pr,mengerjakan tugas',
                'Ruang belajar mandiri dapat dipakai siswa terdaftar pada Senin-Sabtu pukul 13.00-20.00 WIB, gratis, dengan pendamping tutor piket yang bisa ditanya soal pekerjaan rumah.'],
            ['Bank soal dan modul belajar', 'fasilitas', 'bank soal,soal latihan,modul,buku,materi,latihan soal,kumpulan soal,pembahasan,rangkuman,bahan belajar',
                'Setiap siswa mendapat modul cetak per semester (Rp75.000) dan akses bank soal dalam format PDF yang dibagikan lewat grup WhatsApp kelas. Pembahasan soal diberikan tutor pada setiap pertemuan.'],
            ['Grup WhatsApp kelas dan orang tua', 'fasilitas', 'grup,grup wa,grup whatsapp,komunikasi,info kelas,pengumuman,group orang tua,tanya tutor',
                'Setiap kelas memiliki grup WhatsApp untuk pengumuman jadwal dan materi. Grup khusus orang tua hanya berisi admin dan orang tua; tutor tidak berada di grup siswa untuk menjaga privasi, dan komunikasi tutor dilakukan lewat admin.'],
            ['Mushola, toilet, dan air minum', 'fasilitas', 'mushola,sholat,toilet,kamar mandi,air minum,galon,kantin,makan,jajan,ibadah,tempat sholat',
                'Tersedia mushola, toilet terpisah putra dan putri, serta dispenser air minum. Tidak ada kantin; siswa boleh membawa bekal dan camilan sehat untuk dimakan di area istirahat.'],
            ['Antar jemput dan area tunggu orang tua', 'fasilitas', 'antar jemput,jemput,shuttle,tunggu,orang tua menunggu,area tunggu,parkir mobil,motor,transport',
                'Kami belum menyediakan antar jemput. Orang tua dapat menunggu di ruang tunggu ber-AC dan area parkir motor tersedia; parkir mobil terbatas sehingga disarankan menurunkan siswa di depan. Siswa diserahkan hanya kepada orang tua atau wali terdaftar.'],
            ['Keamanan dan CCTV', 'fasilitas', 'cctv,keamanan,satpam,pengawasan,kekerasan,perlindungan anak,tenang,orang asing,tutor aman',
                'Setiap ruang kelas dan area umum dipantau CCTV, dan petugas piket berjaga selama jam kelas. Tutor wajib menandatangani kode etik perlindungan anak, dan tidak ada tutor yang diperkenankan berkomunikasi pribadi dengan siswa di luar kanal resmi.'],
            ['Metode belajar Asentra: Pahami, Latih, Uji', 'fasilitas', 'metode,cara belajar,metode belajar,pendekatan,sistem belajar,kurikulum bimbel,gaya mengajar,strategi,efektif',
                'Setiap pertemuan mengikuti tiga tahap: Pahami (penjelasan konsep singkat), Latih (soal bertahap dengan bimbingan tutor), dan Uji (kuis akhir pertemuan). Hasil kuis dipakai tutor menyusun latihan berikutnya dan menjadi bahan laporan bulanan.'],
            ['Rasio tutor dan siswa', 'fasilitas', 'rasio,jumlah siswa,satu kelas berapa,tutor berapa,kelas kecil,berapa murid,perhatian,kapasitas kelas',
                'Kelas SD kelas 1-3 maksimal 8 siswa, kelas lain maksimal 12 siswa dengan satu tutor, sehingga tutor dapat memantau tiap siswa. Kelas olimpiade maksimal 10 siswa dan TK B maksimal 6 anak.'],
            ['Memilih atau mengganti tutor', 'fasilitas', 'ganti tutor,pilih tutor,request tutor,tutor laki-laki,tutor perempuan,tidak cocok,tutor lain,pindah tutor,tutor favorit',
                'Untuk kelas privat dan semi privat orang tua dapat meminta tutor tertentu atau preferensi jenis kelamin. Bila anak merasa kurang cocok, penggantian tutor dapat diajukan ke admin dan diproses dalam 1 minggu tanpa biaya.'],
            ['Perlengkapan yang perlu dibawa siswa', 'fasilitas', 'bawa apa,perlengkapan,alat tulis,kalkulator,buku,tas,laptop,tablet,seragam,pakaian,bawa',
                'Siswa cukup membawa alat tulis dan buku tulis; modul disediakan. Siswa SMA dianjurkan membawa kalkulator ilmiah untuk fisika dan kimia. Tidak ada seragam; pakaian bebas dan sopan.'],
            ['Penggunaan ponsel di kelas', 'fasilitas', 'hp,ponsel,handphone,gadget,smartphone,main hp,tablet,game,media sosial',
                'Siswa diminta menyimpan ponsel selama kelas dan hanya memakainya untuk keperluan belajar atas arahan tutor. Orang tua yang perlu menghubungi anak saat kelas dapat menghubungi admin.'],
            ['Kontak resmi dan media sosial', 'fasilitas', 'kontak,hubungi,nomor,telepon,email,instagram,sosial media,ig,tiktok,website,alamat email,call',
                'Kanal resmi kami adalah WhatsApp ini. Admin dapat dihubungi pada jam operasional, dan di luar jam itu pesan dijawab oleh asisten virtual dan dibalas admin pada hari kerja berikutnya. Informasi program juga dibagikan lewat Instagram @asentra.bimbel dan email halo@asentra.example.'],
            ['Cabang dan lokasi kelas', 'fasilitas', 'cabang,lokasi,di mana,alamat,kota,sragen,gondang,pusat,dekat,peta,maps,sekitar',
                'Kantor dan ruang kelas utama berada di Grasak, Gondang, Kabupaten Sragen. Alamat lengkap dan tautan peta dikirim admin saat pendaftaran. Saat ini belum ada cabang lain; untuk di luar Sragen tersedia kelas online.'],
            ['Kebijakan privasi data siswa', 'fasilitas', 'privasi,data pribadi,data siswa,data anak,data aman,data anak saya,rahasia,keamanan data,foto,dokumentasi,dibagikan,kerahasiaan',
                'Data siswa dan orang tua hanya dipakai untuk keperluan pembelajaran dan komunikasi bimbel, tidak dijual atau dibagikan ke pihak ketiga. Foto atau dokumentasi kegiatan hanya dipublikasikan dengan persetujuan orang tua.'],
            ['Kami tidak menjanjikan hasil tertentu', 'fasilitas', 'pasti lulus,janji kelulusan,hasil belajar,target nilai,lolos,diterima ptn,janji',
                'Kami tidak menjanjikan kelulusan, peringkat, atau nilai tertentu karena hasil belajar dipengaruhi banyak faktor. Yang kami jamin adalah pendampingan terstruktur, tutor yang kompeten, evaluasi rutin, dan laporan perkembangan yang transparan.'],
            ['Evaluasi dan pemantauan kemajuan siswa', 'fasilitas', 'evaluasi,ulangan,kuis,pantau,progres,kemajuan,nilai naik,laporan,hasil tes,perkembangan,grafik',
                'Kemajuan dipantau lewat kuis tiap pertemuan, ulangan bulanan, dan tryout berkala. Hasilnya dirangkum dalam laporan bulanan yang memuat kehadiran, nilai latihan, area yang perlu diperkuat, dan saran tutor.'],
            ['Layanan WhatsApp dan asisten virtual', 'fasilitas', 'asisten,bot,ai,virtual,robot,dijawab siapa,manusia,balasan otomatis,admin atau bot,chat,siapa yang menjawab',
                'Pertanyaan umum di WhatsApp ini dijawab asisten virtual bimbel berdasarkan informasi resmi kami. Untuk hal yang perlu keputusan, seperti keluhan atau pembayaran khusus, pesan diteruskan ke admin dan dibalas pada jam operasional.'],
            ['Orang tua menunggu atau mengamati kelas', 'fasilitas', 'mengamati,lihat kelas,observasi,duduk di kelas,pantau kelas,orang tua masuk,tonton,kunjungan,lihat ruang kelas',
                'Orang tua dapat menunggu di ruang tunggu. Untuk melihat kondisi ruang kelas atau mengamati kelas, silakan buat janji lewat admin agar tidak mengganggu jalannya pembelajaran; calon siswa juga dipersilakan mencoba kelas trial gratis.'],

            // ===================== KEBIJAKAN & TOPIK UMUM =====================
            ['Keunggulan Bimbel Asentra', 'program', 'keunggulan,kelebihan,kenapa asentra,beda dengan bimbel lain,alasan memilih,unggul,pilihan,testimoni,review,bagus',
                'Kelebihan kami: kelas kecil (maksimal 12 siswa), tutor lulusan perguruan tinggi negeri yang melalui seleksi dan pelatihan, evaluasi rutin dengan laporan bulanan ke orang tua, dan biaya yang transparan tanpa biaya tersembunyi. Calon siswa bebas mencoba satu pertemuan trial gratis.'],
            ['Bimbel untuk anak yang malas atau sulit fokus belajar', 'program', 'malas,tidak semangat,susah fokus,bosan,tidak mau belajar,motivasi,anak sulit belajar,kurang percaya diri,tidak suka belajar',
                'Tutor memakai pendekatan bertahap dengan target kecil agar anak merasa mampu, memberi umpan balik positif, dan mengatur durasi latihan sesuai daya fokus. Orang tua dapat berkonsultasi dengan koordinator akademik. Kelas privat atau semi privat sering lebih cocok untuk anak yang sulit fokus.'],
            ['Alur sejak mendaftar sampai mulai belajar', 'pendaftaran', 'alur,tahapan,proses,langkah,setelah daftar,mulai belajar,kapan mulai,berapa lama,prosedur,urutan',
                'Alur: hubungi admin, pilih program dan jadwal (boleh trial), bayar pendaftaran dan bulan pertama, terima jadwal dan modul, lalu mulai kelas. Proses pendaftaran biasanya selesai dalam satu hari, dan siswa dapat mulai pada pertemuan terdekat atau awal bulan berikutnya.'],
            ['Pertanyaan tentang UTS, UAS, dan ujian sekolah', 'program', 'uts,uas,ujian,ulangan,pas,pts,ujian sekolah,persiapan ujian,remedial sekolah,nilai rapor,ujian semester',
                'Menjelang UTS dan UAS dibuka kelas pendalaman dua minggu tanpa biaya untuk siswa aktif. Tutor juga membantu persiapan ulangan harian sekolah bila siswa membawa kisi-kisi atau soal latihan dari sekolah.'],
            ['Bantuan pekerjaan rumah (PR)', 'program', 'pr,tugas sekolah,pekerjaan rumah,bantu pr,tugas,mengerjakan pr,homework,tanya soal,tugas kelompok,projek',
                'Siswa boleh membawa PR untuk dibahas bersama tutor pada kelas atau di ruang belajar mandiri. Tutor membimbing cara mengerjakan dan tidak mengerjakan tugas menggantikan siswa.'],
            ['Kehadiran orang tua pada hari pertama', 'pendaftaran', 'hari pertama,pertama masuk,anak malu,anak takut,adaptasi,antar anak,tanya hari pertama,mengantar,siap-siap',
                'Pada hari pertama orang tua dipersilakan mengantar dan menunggu di ruang tunggu. Tutor menyambut dan memperkenalkan diri agar anak nyaman, dan admin menghubungi orang tua setelah pertemuan pertama untuk menanyakan kesan anak.'],
            ['Promo pendaftaran dan program referral', 'biaya', 'promo,diskon,referral,ajak teman,teman,rekomendasi,gratis pendaftaran,bonus,potongan,hemat,voucher',
                'Biaya pendaftaran Rp100.000 digratiskan pada masa promo, yang diumumkan admin. Program referral: siswa aktif yang mengajak teman mendaftar mendapat potongan Rp50.000 pada bulan berikutnya untuk setiap teman yang resmi terdaftar. Promo tidak dapat digabung dengan skema kakak-beradik.'],
        ];
    }
}
