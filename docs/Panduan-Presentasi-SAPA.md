# Panduan Presentasi SAPA (Seluruh Proyek)

Dokumen ini bukan untuk dikumpulkan. Demo mencakup seluruh sistem yang sudah jadi (Sprint 1 dan Sprint 2), bukan hanya Sprint 2. Isinya naskah, urutan demo, akun login, dan pesan uji untuk presentasi.
Durasi yang diasumsikan sekitar 10 menit. Kalau waktu lebih pendek, lewati bagian bertanda *(opsional)*.

---

## 0. Persiapan (30–60 menit sebelum tampil)

**Nyalakan layanan** (tiga terminal, atau dua kalau memakai `composer dev`):

```bash
# Terminal 1: Laravel + queue worker + Vite
cd ~/Documents/Projects/Captone_SAPA
git checkout feat/sprint-2
composer dev

# Terminal 2: gateway WhatsApp
cd ~/Documents/Projects/Captone_SAPA/wa-gateway
npm start
```

**Checklist (centang semuanya):**

- [ ] Buka `http://localhost:8000`, halaman login muncul.
- [ ] Menu **Nomor WhatsApp**: nomor "Rifqi" berstatus **Tersambung**. Kalau tidak, tautkan ulang lewat QR.
- [ ] Menu **Pengaturan AI**: nomor HP yang akan dipakai mengetes ada di daftar **Nomor uji**.
- [ ] Mode AI nomor "Rifqi" adalah **otomatis**.
- [ ] Artikel demo sudah masuk: menu **Basis Pengetahuan** menampilkan sekitar 30 artikel.
  Kalau belum: `php artisan db:seed --class=ArtikelDemoSeeder`
- [ ] Queue worker hidup. Tanpa worker, AI tidak membalas. Restart kalau sempat mengubah kode.
- [ ] Sinyal internet stabil karena AI memanggil layanan SumoPod.
- [ ] **Privasi:** buka **Kotak Masuk** dan **Kontak**. Kalau ada nama atau pesan orang lain dari uji coba lama, siapkan akun/tab lain atau jangan buka menu itu di layar proyektor.
- [ ] HP kedua siap dengan WhatsApp aktif, bukan HP yang tertaut ke gateway.
- [ ] Cadangan: rekam layar satu kali demo yang berhasil sebelum tampil.

**Rencana cadangan kalau WhatsApp atau AI bermasalah**
- Ubah `.env` menjadi `WHATSAPP_DRIVER=fake` dan `AI_DRIVER=fake`, lalu restart. Aplikasi tetap bisa didemokan dengan data seeder.
- Atau pakai terminal: `php artisan ai:jawab "Bisa trial dulu?"` menampilkan jawaban, sumber artikel, dan skor keyakinan tanpa WhatsApp.

---

## 1. Akun login

Semua akun berpassword **`password123`**.

| Peran | Email | Dipakai untuk |
|---|---|---|
| Administrator | `admin@asentra.sch.id` | Demo utama: semua menu |
| Supervisor | `supervisor@asentra.sch.id` | Opsional: akses dibatasi per nomor |
| Agen/CS | `dewi@asentra.sch.id` | Demo hak akses per nomor (BR03) |
| Nonaktif | `nonaktif@asentra.sch.id` | Ditolak saat login |

---

## 2. Naskah dan alur presentasi

### 2.1 Pembuka dan masalah (±1 menit)

> "Selamat malam. Kami dari Kelompok 1, mengerjakan **SAPA**, Sistem Asisten Percakapan Asentra, untuk Bimbel Asentra.
> Masalahnya: bimbel menerima banyak pertanyaan lewat WhatsApp: biaya, jadwal, cara daftar. Pertanyaannya berulang, dibalas manual, dan sering telat. Calon siswa yang tidak dibalas cepat biasanya pindah ke bimbel lain.
> SAPA menjawab pertanyaan rutin secara otomatis, menyerahkan yang sulit ke admin, dan mencatat calon siswa sebagai prospek tanpa input manual."

### 2.2 Gambaran sistem (±1 menit)

> "Sistem punya tiga bagian: aplikasi web (Laravel) untuk admin, gateway WhatsApp (Node/Baileys) yang menyambungkan nomor, dan mesin AI yang menjawab berdasarkan **basis pengetahuan**, yaitu artikel resmi bimbel.
> Prinsip kuncinya: **AI hanya boleh menjawab dari artikel**. Kalau tidak ada dasarnya atau keyakinannya rendah, pesan diteruskan ke admin, bukan dikarang."

### 2.3 Demo langsung (±5–6 menit)

Ikuti urutan di bawah. Setiap langkah ada kalimat singkat untuk diucapkan.

**Langkah 1: Login dan nomor WhatsApp**
Login sebagai `admin@asentra.sch.id`. Buka **Nomor WhatsApp**.
> "Admin bisa mengelola beberapa nomor. Di sini terlihat status sesi dan mode AI per nomor: draf, otomatis, atau mati."

**Langkah 2: Basis pengetahuan**
Buka **Basis Pengetahuan**.
> "Ini sumber jawaban AI: jadwal, biaya, program, pendaftaran. Artikel bisa dinonaktifkan kapan saja. Artikel draf tidak akan pernah dipakai AI. Data yang tampil sekarang data demo; isi aslinya dari mitra."

**Langkah 3: Chat langsung (bagian terpenting)**
Dari HP kedua, kirim pesan ke nomor yang tertaut. Pesan lengkap ada di bagian 3. Buka **Kotak Masuk** di laptop.
> "Saya kirim pertanyaan seperti calon orang tua. Perhatikan: jawaban masuk otomatis dengan jeda beberapa detik agar terlihat natural dan aman dari pemblokiran."

Tunjukkan di panel kanan percakapan:
- label **keputusan AI** (dijawab atau dieskalasi),
- **sumber artikel** dan skor keyakinan,
- tahap dan skor **prospek**.

**Langkah 4: Eskalasi**
Kirim pesan yang harus dieskalasi (bagian 3, pesan 8–10).
> "Untuk hal yang tidak ada di basis pengetahuan, atau bernada kecewa, AI tidak mengarang. Percakapan ditandai **Eskalasi AI** dan menunggu admin."

**Langkah 5: Kontak dan prospek otomatis**
Buka **Kontak**, lalu **Prospek**.
> "Dari chat tadi, sistem mengenali nama anak, kelas, dan mata pelajaran, lalu mengisi kontak dan membuat prospek secara otomatis, tanpa AI, dengan aturan. Setiap prospek punya **skor prioritas 0–100** dari lima komponen: kelengkapan data, urgensi, minat, responsivitas, dan riwayat. Admin tinggal menindaklanjuti yang skornya tinggi dan wajib menulis catatan setiap tindak lanjut."

Klik satu prospek untuk menunjukkan rincian skor.

**Langkah 6: Hak akses *(opsional, 30 detik)***
Login sebagai `dewi@asentra.sch.id` di jendela penyamaran.
> "Agen hanya melihat nomor yang diizinkan untuknya. Nomor Sales tidak muncul sama sekali."

**Langkah 7: Pengaturan AI *(opsional)***
Buka **Pengaturan AI**.
> "Kata kunci eskalasi, jeda balasan, dan nomor uji bisa diatur tanpa mengubah kode."

### 2.4 Kualitas dan pengujian (±1 menit)

> "Untuk memastikan AI tidak berhalusinasi, kami membuat **49 soal kalibrasi** dan mengukurnya otomatis dengan satu perintah. Pada set awal hasilnya **49 dari 49 benar** dan **0 dari 22 halusinasi**, artinya tidak ada jawaban karangan untuk pertanyaan yang di luar cakupan.
> Selain itu ada **263 tes otomatis** dengan 1.209 pengecekan, semuanya lulus. Hak akses, catatan wajib, dan aturan skor semuanya tertutup tes."

### 2.5 Progres per sprint dan rencana (±1 menit)

> "Sprint 1 selesai: autentikasi, tim dan akses, nomor WhatsApp, kotak masuk. **Sprint 2 selesai**: basis pengetahuan, AI, ekstraksi otomatis, kontak, dan CRM dengan skor prospek. Sprint 3 mengerjakan **mesin anti-ban**, **dasbor dengan data nyata**, **log audit dan pusat risiko**, pengujian menyeluruh dengan UAT, dan dokumentasi."

> **Jujur soal batasan:** halaman **Dasbor** dan **Log Audit** saat ini masih tampilan dengan data contoh. Pengisian data nyatanya masuk Sprint 3. Kalau ditanya, jawab itu. Jangan menyebutnya data sungguhan. Isi basis pengetahuan juga masih data demo karena dokumen mitra belum diterima.

---

## 3. Pesan uji untuk demo chat

Kirim dari HP kedua ke nomor yang tertaut. Hasil di bawah sudah saya coba lewat `php artisan ai:jawab` pada artikel demo.
**Jangan memakai kata "admin", "refund", "komplain", atau "bicara manusia"** di pesan yang ingin dijawab AI. Keempat kata itu adalah kata kunci eskalasi bawaan dan langsung memicu penerusan ke admin.

### A. Pesan yang akan DIJAWAB AI (kirim urut)

| # | Kirim | Harusnya dijawab dari artikel | Keyakinan |
|---|---|---|---|
| 1 | `Halo, nama anak saya Nova, kelas 8 SMP, mau les matematika, berapa biayanya?` | Jadwal dan biaya SMP kelas 8 (mulai Rp450.000/bulan, Selasa dan Kamis). **Sekaligus membuat kontak dan prospek baru.** | 1.00 |
| 2 | `Bisa trial dulu?` | Kelas percobaan gratis | 1.00 |
| 3 | `Cara daftarnya gimana?` | Langkah pendaftaran lima tahap | 1.00 |
| 4 | `Pembayaran bisa dicicil?` | Cara pembayaran dan cicilan | 0.85 |
| 5 | `Ada kelas online?` | Kelas online dan rekaman materi | 1.00 |
| 6 | `Ada diskon kalau daftar dua anak?` | Paket hemat dan promo | 0.88 |
| 7 | `Biaya les SD kelas 5 berapa?` | Program SD kelas 4-6 (Rp350.000/bulan) | 1.00 |

Cadangan bila ingin tambah: `Biaya les matematika SMA kelas 11 berapa?`, `Kelas UTBK jadwalnya kapan?`, `Kantor buka sampai jam berapa hari Sabtu?`, `Gurunya lulusan mana?`, `Anak saya mau ganti jadwal, bisa?`, `Apakah ada laporan perkembangan untuk orang tua?`.

### B. Pesan yang akan DIESKALASI

| # | Kirim | Hasil | Penyebab |
|---|---|---|---|
| 8 | `Ada les bahasa Mandarin?` | Dieskalasi | Tidak ada artikelnya, jadi AI tidak mengarang |
| 9 | `Saya kecewa banget, anak saya ga diajar dengan benar!` | Dieskalasi | Keyakinan AI rendah (0.52, di bawah ambang 0.62) karena tidak ada artikel yang cocok |
| 10 | `Mau bicara dengan admin` | Dieskalasi seketika | Kata kunci "admin" |

Balasan eskalasi yang diterima pelanggan: *"Pertanyaan Anda kami teruskan ke admin."*

Catatan: pesan `Kalau mau berhenti bisa refund?` juga otomatis dieskalasi karena kata kunci "refund". Itu disengaja: soal uang dan kebijakan ditangani manusia. Kalau ada yang bertanya, ini jawabannya.

### C. Urutan yang disarankan di panggung
1. Pesan **1** (paling menarik: ada nama, kelas, mapel, biaya, lalu kontak dan prospek otomatis).
2. Pesan **2** atau **3** (cepat dan jelas).
3. Pesan **8** (eskalasi: menunjukkan AI tahu batasnya).
4. Pesan **10** (eskalasi lewat kata kunci, opsional).

Jeda balasan sekitar 3–8 detik. Isi waktu itu dengan bicara.

### D. Hal yang diperhatikan saat chat
- Setiap nomor dibatasi maksimal 20 balasan AI per jam per percakapan. Jangan kirim lebih dari 8 pesan.
- Pesan lama yang belum dibalas tidak dijawab ulang. AI hanya menjawab pesan pelanggan terbaru (BR08).
- Kalau balasan tidak muncul setelah 20 detik: cek queue worker (`composer dev` hidup?), lalu sambungan gateway, lalu internet.

---

## 4. Antisipasi pertanyaan penguji

| Pertanyaan | Jawaban singkat |
|---|---|
| Kenapa AI bisa salah menjawab? | AI hanya boleh menjawab dari artikel yang aktif. Ada ambang keyakinan dan pemeriksaan tambahan (misalnya nominal harus ada di artikel untuk pertanyaan harga). Hasil kalibrasi: 0 halusinasi pada 22 soal di luar cakupan. |
| Bagaimana kalau pelanggan marah? | Nada marah dan kata kunci eskalasi langsung meneruskan ke admin. AI tidak membalas dengan kata-kata sendiri. |
| Apakah nomor bisa diblokir WhatsApp? | Itu risiko nyata dari gateway tidak resmi. Kami menambahkan jeda acak, batas balasan per jam, dan mesin anti-ban penuh dikerjakan di Sprint 3. |
| Data pelanggan aman? | Akses dibatasi per nomor dan per peran, ada log audit, dan kunci API disimpan terenkripsi. Basis data produksi dimulai kosong. |
| Kenapa tidak pakai React seperti di SRS? | Diputuskan memakai Blade + Alpine supaya lebih sederhana untuk tim dan satu aplikasi tanpa API terpisah. Revisi SRS sedang dilakukan. |
| Isi artikel dari mana? | Saat ini data demo. Dokumen asli dari mitra masih ditunggu, dan setelah masuk kalibrasi diulang. |
| Berapa biaya AI? | Memakai model kecil (gpt-4o-mini via SumoPod). Satu jawaban sekitar 500–600 token masuk dan puluhan token keluar. |
| Kenapa dasbor/log audit masih contoh? | Terjadwal di Sprint 3 (US13 dan US14). Pencatatan audit sudah berjalan di belakang layar. |
| Bagaimana dites? | 263 tes otomatis, kalibrasi 49 soal, dan uji nyata lewat WhatsApp. |

---

## 5. Angka yang boleh disebut

- Sprint 1: 4 user story (US01–04), 24 story point. Sprint 2: 7 user story (PB-05 sampai PB-11), 33 story point. Total 57 SP selesai dari 89 SP rencana (Sprint 3 sisanya 32 SP).
- 263 tes otomatis, 1.209 pengecekan, semua lulus.
- Kalibrasi AI set awal: 49/49 benar, halusinasi 0/22.
- Mode aturan (cadangan tanpa AI): 46/49, halusinasi 0.
- Skor prospek: 5 komponen (kelengkapan 25, urgensi 25, minat 20, responsivitas 15, riwayat 15).
- Basis pengetahuan demo: 30 artikel (29 aktif).

**Jangan disebut:** kunci API atau nomor HP pribadi, serta angka di Dasbor dan Log Audit sebagai data nyata.
