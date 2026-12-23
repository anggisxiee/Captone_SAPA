# Catatan Pengumpulan SAPA (Kelompok 1)

SAPA (Sistem Asisten Pelanggan dan Akuisisi) adalah aplikasi web untuk Bimbel Asentra: pesan WhatsApp pelanggan
dijawab AI dari basis pengetahuan, pesan yang tidak bisa dijawab diteruskan ke admin, dan percakapan otomatis
menjadi kontak dan prospek yang diurutkan menurut skor prioritas.

Stack: Laravel 12 (PHP 8.2+), Blade + Alpine + Tailwind, SQLite (FTS5), antrean `database`, dan gateway
WhatsApp Node.js + Baileys di `wa-gateway/`.

## 1. Cara menjalankan dari zip (dengan WhatsApp sungguhan)

Butuh PHP 8.2+ (ekstensi sqlite, mbstring, gd), Composer, dan Node.js 20.19+.

```bash
composer setup-demo   # install, .env aplikasi dan gateway, key, migrate, semua data demo, npm install + build
composer start        # server (:8000), queue worker, scheduler, dan gateway WhatsApp sekaligus
```

Buka http://127.0.0.1:8000. Keempat proses di atas wajib hidup bersamaan: tanpa queue worker AI tidak membalas,
dan tanpa gateway tidak ada pesan WhatsApp yang masuk atau keluar. (`composer dev` juga ada, tetapi tidak
menjalankan gateway dan memakai `pail` yang butuh ekstensi `pcntl` sehingga tidak jalan di Windows.)

**Menautkan nomor dan mencoba AI:**

1. Masuk sebagai admin, buka **Nomor WhatsApp**, pilih "Admisi Asentra", klik **Tautkan**, lalu pindai kode QR
   dengan WhatsApp di ponsel (Setelan > Perangkat tertaut > Tautkan perangkat). Jalur ini memakai Baileys
   (tidak resmi), jadi sebaiknya pakai nomor uji, bukan nomor utama.
2. Mode AI kedua nomor demo adalah **Saran/draf**: AI hanya menyiapkan usulan balasan. Untuk demo balasan
   otomatis, ubah **Mode AI** nomor itu menjadi "Otomatis". Selama daftar "Nomor uji balasan otomatis" di
   Pengaturan AI kosong, AI membalas semua kontak di nomor tersebut, jadi isi daftar itu bila memakai nomor pribadi.
3. Dari ponsel lain, kirim pesan ke nomor tersebut, misalnya "Berapa biaya les matematika SMP kelas 8?", lalu
   buka **Kotak Masuk** untuk melihat percakapan dan jawaban AI. Pesan marah atau berkata "admin" akan diteruskan
   ke agen, dan kontak serta prospek terbentuk otomatis.

**Pengaturan rahasia.** Repositori tidak menyimpan kunci atau token apa pun. `composer setup-demo` membuat token
gateway acak dan menuliskannya ke `WHATSAPP_WEBHOOK_TOKEN` di `.env` dan `GATEWAY_TOKEN` di `wa-gateway/.env`
(`scripts/isi-token-gateway.php`; nilai yang sudah diisi tidak ditimpa). Kunci penyedia AI diisi lewat `AI_API_KEY`
di `.env` atau halaman **Pengaturan AI** (tersimpan terenkripsi). Tanpa kunci AI sistem memakai mode aturan
(mengutip artikel).

Akun demo (kata sandi semua `password123`):

| Email | Peran |
|---|---|
| `admin@asentra.sch.id` | Administrator (semua menu) |
| `supervisor@asentra.sch.id` | Supervisor |
| `dewi@asentra.sch.id` | Agen/CS (hanya nomor yang ditugaskan) |

Tes otomatis: `php artisan test` (331 tes) dan `cd wa-gateway && npm test`.
Mode tanpa WhatsApp untuk tes: set `WHATSAPP_DRIVER=fake` dan `AI_DRIVER=fake` (dipakai oleh tes otomatis).

## 2. Fitur yang sudah ada

- **Sprint 1:** login dan peran, Tim & Akses, Nomor WhatsApp (penautan QR), gateway Baileys, Kotak Masuk, antrean pesan keluar, Pusat Risiko.
- **Sprint 2:** basis pengetahuan dengan pencarian FTS5, mesin jawaban AI dengan eskalasi, kontak dan prospek otomatis, skor prioritas prospek (rumus, tanpa AI), Pengaturan AI, kalibrasi.
- **Sprint 3:** mesin anti-ban (jam kirim, batas per menit/jam/hari, pemanasan nomor baru, guardrail), dasbor data nyata dengan metrik harian, Log Audit (filter, ekspor), pengamanan Tim & Akses.
- **Saran dosen:** halaman **Laporan** (topik pertanyaan terbanyak, hot keyword, demografi prospek) dengan **unduh PDF**.

Rincian lengkap: `README.md` dan `docs/Panduan-Fitur-SAPA.md`.

## 3. Yang masih data sementara atau belum selesai (jujur)

Daftar lengkap ada di `docs/Status-Sprint-3.md`. Ringkasnya:

- **Seluruh isi basis pengetahuan (112 artikel) dan riwayat percakapan demo adalah data rekaan**, termasuk harga, jadwal, beasiswa, alamat media sosial. Dokumen asli dari mitra belum diterima. Nomor pelanggan demo berpola 0812-0000-xxxx.
- Nilai batas anti-ban adalah usulan tim dan belum disetujui pihak bisnis, serta belum diuji di WhatsApp sungguhan.
- Bobot skor prospek (25/25/20/15/15) adalah bobot awal, belum divalidasi dengan data konversi.
- UAT dengan skor SUS (target 68) belum dijalankan; naskahnya ada di `docs/UAT-Sprint-3.md`.
- Belum di-deploy ke server dan belum diuji beban.
- Jalur WhatsApp memakai Baileys (tidak resmi), sehingga ada risiko pemblokiran. Untuk produksi disarankan WhatsApp Business API resmi.
- Kolom kota dan sebagian demografi prospek hanya terisi bila kontak diisi.

## 4. Deploy ke server (ringkas)

Tingkat kesulitan sedang. Tidak butuh server database karena memakai SQLite, tetapi ada empat proses yang harus
hidup bersamaan:

| Proses | Fungsi | Cara menjalankan |
|---|---|---|
| Web (Nginx + PHP-FPM) | Aplikasi Laravel | Arahkan root ke `public/` |
| Queue worker | Balasan AI dan pengiriman pesan | `php artisan queue:work --tries=1 --timeout=90` di bawah Supervisor/systemd |
| Scheduler | Antrean tertunda dan metrik harian | cron: `* * * * * cd /path && php artisan schedule:run` |
| Gateway WhatsApp (Node 20.19+) | Terhubung ke WhatsApp | `cd wa-gateway && npm install && npm start` di bawah pm2/systemd |

Langkah inti: `composer install --no-dev`, salin `.env` (APP_ENV=production, APP_DEBUG=false, token webhook sama di
kedua sisi, `WHATSAPP_DRIVER=baileys`), `php artisan key:generate`, `migrate --force`, `npm run build` (Node hanya
perlu saat build untuk Laravel; build boleh dilakukan di laptop lalu `public/build` diunggah), `config:cache`,
HTTPS (mis. Certbot). Gateway hanya boleh mendengarkan `127.0.0.1`. Folder `wa-gateway/auth/` harus permanen dan
tidak boleh dibagikan (isinya kredensial akun WhatsApp). Cadangkan `database/database.sqlite` secara berkala.
Spesifikasi minimum yang masuk akal: 1 vCPU, 2 GB RAM.

## 5. Isi zip dan hal yang JANGAN disertakan

Sertakan kode (`app`, `bootstrap`, `config`, `database`, `docs`, `public`, `resources`, `routes`, `tests`,
`wa-gateway/src` dan `wa-gateway/test`, file `composer.*`, `package*.json`, `.env.example`, `README.md`).

Jangan sertakan: `.env` (berisi kunci API), `wa-gateway/auth/` (sesi WhatsApp), `database/database.sqlite` dari
laptop pengembang (berisi chat pribadi), `vendor/`, `node_modules/`, dan `public/build/` (dibuat ulang lewat
`npm run build`). Cara paling aman: setelah semua perubahan di-commit, jalankan
`git archive --format=zip -o sapa.zip HEAD`, yang hanya memuat file yang dilacak git.
