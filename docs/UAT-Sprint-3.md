# UAT Sprint 3 dan kuesioner SUS (US16)

Tujuan: menilai apakah pengguna sebenarnya (admin/CS, supervisor, administrator) bisa memakai SAPA tanpa
dibimbing. Target: **skor SUS rata-rata ≥ 68** (batas "dapat diterima" menurut literatur SUS).

## Persiapan

- Database demo bersih + data demo (lihat [Status-Sprint-3.md](Status-Sprint-3.md) bagian 4).
- 3-5 responden. Idealnya 2 agen/CS, 1 supervisor, 1 administrator dari pihak bimbel.
- Satu fasilitator mencatat waktu dan titik bingung; **jangan membantu** kecuali responden menyerah (> 3 menit).
- Akun: `dewi@asentra.sch.id` (Agen/CS), `supervisor@asentra.sch.id`, `admin@asentra.sch.id`; kata sandi `password123`.

## Tugas

Berikan tugas satu per satu, tanpa memberi tahu menu mana yang dipakai. Catat: berhasil/gagal, waktu, komentar.

| # | Peran | Tugas | Berhasil bila |
|---|---|---|---|
| T1 | Semua | Masuk ke aplikasi | Sampai ke halaman awal sesuai peran |
| T2 | Agen | Cari percakapan yang belum dibalas dan kirim balasan "Baik, kami cek dulu ya" | Pesan tampil di percakapan |
| T3 | Agen | Ubah tahap prospek "Rina" (atau prospek mana pun) menjadi "Penawaran" dengan catatan | Tahap berubah, aktivitas tercatat |
| T4 | Agen | Cari kontak berdasarkan nama dan ekspor daftar kontak ke CSV | File CSV terunduh |
| T5 | Supervisor | Tambahkan artikel basis pengetahuan tentang "diskon pendaftaran awal tahun" lalu uji lewat Uji Pencarian | Artikel muncul pada hasil uji |
| T6 | Supervisor | Ubah batas pesan per jam di Pengaturan AI menjadi 100 | Tersimpan, tercatat di Log Audit |
| T7 | Supervisor | Temukan siapa yang terakhir mengubah Pengaturan AI dan kapan | Menyebut nama dan waktu dari Log Audit |
| T8 | Supervisor | Tinjau pesan yang ditahan guardrail di Antrean & Risiko dan putuskan | Status berubah, riwayat tercatat |
| T9 | Administrator | Tambah pengguna baru berperan Agen/CS dengan hak "Balas chat" pada satu nomor | Akun baru bisa masuk |
| T10 | Administrator | Nonaktifkan akun tersebut | Akun tidak bisa masuk lagi |
| T11 | Semua | Dari Dasbor, sebutkan berapa pesan masuk 7 hari terakhir dan jam tersibuk | Jawaban cocok dengan dasbor |

Sesuaikan T2-T4 dengan data yang ada; semua tugas bisa dilakukan dengan data demo.

## Kuesioner SUS (isi setelah semua tugas)

Skala 1 (sangat tidak setuju) sampai 5 (sangat setuju).

1. Saya pikir saya akan sering menggunakan sistem ini.
2. Saya merasa sistem ini terlalu rumit tanpa perlu.
3. Saya merasa sistem ini mudah digunakan.
4. Saya pikir saya akan membutuhkan bantuan orang teknis untuk dapat menggunakan sistem ini.
5. Saya merasa berbagai fungsi pada sistem ini terintegrasi dengan baik.
6. Saya merasa ada terlalu banyak ketidakkonsistenan pada sistem ini.
7. Saya membayangkan kebanyakan orang akan belajar menggunakan sistem ini dengan sangat cepat.
8. Saya merasa sistem ini sangat merepotkan untuk digunakan.
9. Saya merasa sangat percaya diri menggunakan sistem ini.
10. Saya perlu belajar banyak hal sebelum dapat menggunakan sistem ini.

Tambahan (terbuka): (a) bagian paling membantu, (b) bagian paling membingungkan, (c) fitur yang kurang.

## Menghitung skor

Per responden:

- Soal **ganjil** (1, 3, 5, 7, 9): skor = jawaban - 1.
- Soal **genap** (2, 4, 6, 8, 10): skor = 5 - jawaban.
- Jumlahkan kesepuluh skor, kalikan **2,5** → skor SUS 0-100.

Skor akhir = rata-rata seluruh responden.

| Skor | Arti kasar |
|---|---|
| ≥ 80 | Sangat baik |
| 68-79 | Baik / dapat diterima |
| 51-67 | Perlu perbaikan |
| ≤ 50 | Bermasalah |

Contoh: jawaban 4,2,4,2,4,2,4,2,4,2 → ganjil (4-1)×5 = 15, genap (5-2)×5 = 15 → 30 × 2,5 = **75**.

## Lembar hasil (salin per responden)

| Responden | Peran | T1 | T2 | T3 | T4 | T5 | T6 | T7 | T8 | T9 | T10 | T11 | Skor SUS | Catatan |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| R1 | | | | | | | | | | | | | | |

Keberhasilan tugas ≥ 80% dan skor SUS ≥ 68 = lolos UAT. Temuan yang menghambat tugas dicatat sebagai bug/perbaikan
Sprint berikutnya.

## Pengujian menyeluruh otomatis (bagian US16)

```bash
php artisan test                 # 302 tes
cd wa-gateway && npm test        # gateway
```

Uji manual tambahan sebelum UAT: login semua peran, kirim dan terima pesan nyata lewat nomor uji, uji batas anti-ban
(turunkan batas per menit menjadi 2 di Pengaturan AI lalu kirim 3 balasan beruntun: yang ketiga harus berstatus
Ditunda), dan periksa Log Audit setelah tiap langkah.
