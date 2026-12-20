# Status Sprint 3: yang sudah, yang masih data sementara, dan yang kurang

Diperbarui 16 Desember 2026 (Sprint 3: 7-20 Desember). Dokumen ini sengaja jujur: dipakai tim untuk menjawab
"apa yang sebenarnya sudah jalan" dan untuk daftar kerja sisa.

## 1. Sudah selesai di kode (302 tes lulus)

| Story | Isi | Catatan |
|---|---|---|
| US12 Mesin anti-ban | Jam kirim, batas per menit/jam/hari, pemanasan nomor baru, guardrail isi, penundaan otomatis, insiden ke Pusat Risiko | Nilai batas = usulan tim, belum disetujui bisnis |
| US13 Dasbor + metrik harian | Tabel `metrik_harian` diisi dari data mentah; dasbor, grafik, rasio AI vs agen, kinerja per nomor, prospek prioritas; filter nomor dan rentang | Hanya dasbor yang membaca metrik; angka dihitung kode produksi |
| US14 Log Audit + Pusat Risiko | Halaman nyata: filter, pencarian, paginasi, detail, ekspor CSV; pencatatan ditambah untuk Tim & Akses, Nomor WhatsApp, Antrean, Insiden, Balasan agen | Isi pesan pelanggan tidak dicatat |
| US15 Tim & Akses | Semua perubahan tercatat (sebelum/sesudah); admin aktif terakhir dan akun sendiri dilindungi | Kata sandi tidak pernah masuk log |
| Saran dosen (ASN 5) | Halaman Laporan: topik pertanyaan terbanyak, hot keyword, demografi prospek, unduh PDF | Aturan sederhana tanpa AI; kota dan sebagian demografi hanya terisi bila kontak diisi; tren "vs periode lalu" baru bermakna setelah ada data lebih dari satu periode |
| US16 UAT | Naskah, kuesioner SUS, dan rumus skor: [UAT-Sprint-3.md](UAT-Sprint-3.md) | **Pelaksanaan UAT dan skor SUS belum ada**, butuh responden |
| US17 Dokumentasi | README, panduan fitur, panduan presentasi, status ini | Panduan fitur belum memuat detail Sprint 3 secara lengkap |

## 2. Masih memakai data sementara (bukan data bisnis nyata)

| Yang | Sumber sementara | Untuk menggantinya |
|---|---|---|
| Isi basis pengetahuan (biaya, jadwal, program, kebijakan) | `ArtikelDemoSeeder` (25) + `ArtikelDemoLanjutanSeeder` (81; termasuk harga, jadwal, beasiswa, kebijakan, kontak, Instagram, email) + 8 artikel contoh di `DatabaseSeeder` = 113 artikel, **semuanya fiktif** | Dokumen mitra Bimbel Asentra; kelola lewat halaman Basis Pengetahuan |
| Riwayat 30 hari percakapan, prospek, balasan AI/agen, antrean | `DataDemoSprint3Seeder` (198 kontak fiktif, nomor 0812-0000-xxxx, label "Data demo") | Hilang sendiri begitu dipakai nyata; hapus dengan menghapus kontak berlabel "Data demo" atau database baru tanpa seeder itu |
| Log audit dan insiden historis | Seeder yang sama (ditandai `data_demo`, `[demo]`) | Sama |
| Metrik harian 30 hari | Dihitung dari data demo di atas (kodenya nyata, datanya demo) | Otomatis dari data nyata |
| Angka batas anti-ban (8/120/500; pemanasan 3/40/150 dan 5/80/300) | Usulan tim | Persetujuan bisnis; ubah di Pengaturan AI dan `config/antiban.php` |
| Nomor Admisi dan Sales | `DatabaseSeeder` (6281200000001/2), status "Belum tertaut" | Daftarkan nomor sungguhan dan tautkan lewat QR |
| Akun | Semua berkata sandi `password123` | Ganti sebelum produksi |
| Database pengembangan | Masih berisi percakapan WhatsApp pribadi saat uji; **jangan ditampilkan di proyektor** | Gunakan database baru untuk demo |

## 3. Yang masih kurang

1. **UAT sungguhan dan skor SUS (target ≥ 68)**: naskah siap, belum ada responden.
2. **Persetujuan nilai anti-ban** oleh pihak bisnis, dan pengujian di jalur WhatsApp sungguhan (batas sebenarnya tidak diketahui; Baileys tidak resmi).
3. **Artikel nyata dari mitra**; tanpa itu kualitas jawaban AI belum bisa dinilai pada konten asli.
4. **Kalibrasi ulang** `php artisan ai:kalibrasi` dengan AI sungguhan. Set soal ditulis untuk 7 artikel awal, sehingga sekarang banyak soal "seharusnya eskalasi" yang justru sudah punya jawaban di 113 artikel (terbaca sebagai "halusinasi" padahal bukan). Set soal perlu ditulis ulang. Uji manual dengan AI sungguhan menunjukkan perilaku benar: garansi dan "bicara dengan pemilik" tetap diteruskan ke admin, program yang tidak ada dijawab "belum tersedia".
5. **Deploy VPS** (ditunda). Perlu: proses queue worker + scheduler (`schedule:run` tiap menit) + gateway Node, `.env` produksi, HTTPS.
6. **Skor kesehatan nomor** masih dihitung di halaman Antrean & Risiko dari rasio status antrean; kolom `nomor_whatsapp.skor_kesehatan` belum diisi mesin.
7. **Notifikasi** (mis. email/WhatsApp ke supervisor saat insiden Tinggi) belum ada.
8. **Variasi kalimat otomatis** (pengaturan ada di UI) belum diterapkan pada balasan.
9. **Revisi dokumen SRS/workbook**: React → Blade + Alpine, perubahan skema (lihat `docs/skema-vs-srs.md`).
10. **Antrean & Risiko** menampilkan 100 antrean terbaru (belum paginasi penuh).
11. **Konversi** dihitung dari catatan aktivitas "→ Daftar" (teks); bila format catatan diubah, hitungan ikut berubah.
12. **Laporan:** kata kunci memakai daftar kata umum yang ditulis manual (belum ada stemming); topik memakai klasifikasi maksud yang sama dengan ekstraksi prospek, sehingga pesan di luar pola masuk "Lainnya". PDF belum diuji di Windows/Linux.
13. **Tampilan** halaman baru (Log Audit, Dasbor) mengikuti desain redesign tetapi belum diuji lintas browser/ukuran layar.

## 4. Cara menjalankan ulang data demo

```bash
php artisan migrate
php artisan db:seed                                   # bila database masih kosong
php artisan db:seed --class=ArtikelDemoSeeder
php artisan db:seed --class=DataDemoSprint3Seeder
php artisan metrik:hitung --hari=30
npm run build                                          # atau npm run dev
```
