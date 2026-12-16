# Panduan Fitur SAPA (untuk menjawab pertanyaan dosen)

Dokumen ini merangkum **apa yang sudah ada**, **cara kerjanya**, dan **alasan desainnya**, supaya mudah dijelaskan saat sesi tanya jawab.
Bagian 9 berisi pertanyaan yang kemungkinan muncul beserta jawabannya.

> **SAPA** = Sistem Asisten Pelanggan dan Akuisisi, untuk **Bimbingan Belajar Asentra**.
> Teknologi: Laravel 12 (PHP), Blade + Alpine.js + Tailwind 4, SQLite, antrean berbasis database, gateway WhatsApp Node.js (Baileys), penyedia AI kompatibel OpenAI (SumoPod, model `gpt-4o-mini`).

---

## 1. Ringkasan dalam satu menit

**Masalah:** bimbel menerima banyak pertanyaan berulang lewat WhatsApp (biaya, jadwal, cara daftar). Dibalas manual, sering telat, dan calon siswa tidak tercatat rapi.

**Solusi:** SAPA memusatkan beberapa nomor WhatsApp dalam satu kotak masuk, lalu:
1. menjawab pertanyaan rutin secara otomatis **hanya dari artikel resmi bimbel**;
2. meneruskan ke manusia kalau tidak ada dasar jawaban, pelanggan marah, atau topiknya sensitif;
3. mengenali calon siswa dari chat dan membuatkan **kontak dan prospek** otomatis, lengkap dengan **skor prioritas**;
4. mengatur hak akses per orang per nomor, serta mencatat jejak audit.

**Prinsip kunci:** AI tidak boleh mengarang. Tidak ada artikel yang menjawab berarti dieskalasi, bukan ditebak.

### Arsitektur singkat

```
Pelanggan (WhatsApp)
      │  pesan masuk
      ▼
Gateway WhatsApp (Node.js + Baileys, 127.0.0.1:3001)
      │  webhook + token rahasia
      ▼
Aplikasi Laravel ── simpan pesan ── ekstraksi kontak/prospek (aturan)
      │                              └─ antrean: ProsesBalasanAi
      ▼
Mesin Jawaban: kata kunci → nada marah → sapaan → artikel (FTS5) → AI → ambang keyakinan
      │
      ├─ dijawab  → antrean pesan keluar → gateway → pelanggan
      └─ eskalasi → ditandai "Eskalasi AI", menunggu admin/agen
```

Mengapa dipisah gateway dan aplikasi: Baileys butuh proses yang terus hidup dan menyimpan sesi; Laravel tetap bersih dan bisa dites tanpa WhatsApp sungguhan (driver `fake`).

---

## 2. Status per sprint

| Sprint | Periode | Isi | Status |
|---|---|---|---|
| Sprint 1 | 9–22 Nov | Login dan peran, Tim dan Akses, Nomor WhatsApp, Kotak Masuk, antrean pesan keluar, Pusat Risiko (US01–04, 24 SP) | Selesai |
| Sprint 2 | 23 Nov–6 Des | Basis pengetahuan, mesin AI dan eskalasi, balasan otomatis, kontak dan prospek otomatis, CRM dan skor, kalibrasi (PB-05–PB-11, 33 SP) | Selesai |
| Sprint 3 | 7–20 Des | Mesin anti-ban, dasbor dengan data nyata, log audit dan Pusat Risiko lengkap, pengujian menyeluruh dan UAT, dokumentasi (32 SP) | Berjalan |

**Yang jujur perlu diakui (jangan ditutupi kalau ditanya):**
- Halaman **Dasbor** dan tampilan **Log Audit** masih menampilkan data contoh. Pencatatan audit di belakang layar sudah berjalan; halaman penelusurannya Sprint 3.
- **Mesin anti-ban penuh** belum ada. Yang sudah ada: jeda acak dan batas balasan per jam untuk balasan AI. Batas harian, per menit, dan jam kirim untuk semua pesan keluar Sprint 3.
- Isi **basis pengetahuan** masih artikel demo (fiktif). Dokumen asli dari mitra belum diterima.

---

## 3. Fitur Sprint 1 (fondasi)

### 3.1 Login, peran, dan keamanan akun
- Login email dan kata sandi. **Dikunci 5 menit setelah 5 kali gagal** (perlindungan brute force). Akun berstatus Nonaktif ditolak.
- Tiga peran:

| Peran | Akses |
|---|---|
| Agen/CS | Dasbor, Kotak Masuk, Prospek, Kontak, Basis Pengetahuan. Hanya nomor yang ditugaskan. |
| Supervisor | Semua di atas + kelola data Nomor WhatsApp, Pengaturan AI, Antrean dan Risiko, Log Audit |
| Administrator | Semua, termasuk Tim dan Akses serta tautkan atau putuskan sesi WhatsApp |

- Login, logout, dan kegagalan tercatat di **log audit**.
- Pembatasan peran memakai middleware `RoleAccess`, jadi menembak URL langsung tanpa hak akses akan dialihkan.

### 3.2 Tim dan Akses (Administrator)
- Tambah, ubah, hapus pengguna, dan ubah status Aktif atau Nonaktif.
- **Hak akses per nomor** untuk tiap pengguna, empat tingkat: `Tidak ada`, `Lihat saja`, `Balas chat`, `Kelola`.
- Contoh seed: Dewi (Agen) boleh "Balas chat" di nomor Admisi dan "Tidak ada" di nomor Sales, sehingga percakapan Sales tidak tampil baginya sama sekali. Ini aturan **BR03**.

### 3.3 Nomor WhatsApp
- Daftar beberapa nomor dengan label (Admisi, Sales) dan tujuannya.
- **Penautan lewat QR** (pindai dari WhatsApp di HP), **putuskan sesi**, dan status sesi: Belum tertaut, Menunggu pindai, Tersambung, Terputus, Gagal.
- Setiap perubahan status sesi dicatat; kegagalan tercatat sebagai insiden di Pusat Risiko.
- **Mode AI per nomor**: `draf` (bawaan, AI hanya menyiapkan saran), `otomatis` (AI mengirim sendiri), `mati`. Mode bawaan dibuat aman supaya tidak ada pesan terkirim tanpa disetujui.
- Mode uji tanpa HP: tombol "Simulasikan pindai" (driver `fake`).

### 3.4 Gateway WhatsApp (`wa-gateway/`)
- Layanan Node.js terpisah memakai **Baileys** (WhatsApp Web), mendengarkan hanya di `127.0.0.1` (tidak terbuka ke internet).
- Laravel memanggilnya lewat HTTP lokal untuk kirim, tautkan, dan putuskan. Gateway memanggil balik Laravel lewat **webhook** dengan header `X-Gateway-Token` rahasia.
- Webhook idempoten: pesan dengan `id_pesan` sama tidak disimpan dua kali.
- Mengurus identitas `@lid` (format baru WhatsApp) dengan memetakannya ke nomor telepon.
- Sesi disimpan di folder `wa-gateway/auth/` sehingga tidak perlu pindai QR setiap restart.
- **Catatan:** jalur ini tidak resmi (WhatsApp Web), sehingga ada risiko pembatasan nomor. Itu sebabnya ada Pusat Risiko dan rencana mesin anti-ban.

### 3.5 Kotak Masuk
- Daftar percakapan lintas nomor (sesuai hak akses), dengan tab **Semua / Belum dibalas / Ditangani AI**.
- Status percakapan: **Baru, Ditangani AI, Ditangani Agen, Selesai**.
- Agen dapat **ambil alih** percakapan, membalas, menyelesaikan, atau memulai percakapan baru (Pesan baru).
- Pembaruan otomatis tiap 4 detik tanpa refresh dan auto-scroll ke pesan terbaru.
- **Panel kanan** menampilkan konteks pelanggan (jenjang, mata pelajaran, sumber, tahap prospek, skor) dan **Keputusan AI**: dijawab atau dieskalasi, mode, maksud, keyakinan, ambang, artikel terkait. Ada **saran balasan** dengan tombol "Gunakan sebagai balasan" untuk mode draf.

### 3.6 Antrean pesan keluar dan Pusat Risiko
- Setiap balasan masuk **antrean** (`antrean_pesan`) dengan keputusan: `Kirim`, `Terkirim`, `Ditunda`, `Ditahan`, `Gagal`. Dikerjakan oleh queue worker (`KirimPesanKeluar`).
- Gagal kirim **dicoba ulang** sampai `maks_percobaan`, lalu ditandai Gagal. Semua kejadian masuk **Riwayat Antrean**.
- **Pusat Risiko** mencatat insiden (misalnya sesi terputus atau gagal tertaut) dengan status penanganan, dan insiden bisa dibuat manual.
- Halaman **Antrean dan Risiko** menampilkan statistik: dalam antrean, terkirim hari ini, ditunda, ditahan.

---

## 4. Fitur Sprint 2 (kecerdasan dan CRM)

### 4.1 Basis pengetahuan (PB-05)
- Artikel dengan **judul, kategori** (Program, Jadwal, Biaya, Fasilitas, Pendaftaran), **isi, label** (sinonim), dan **status aktif**.
- Hanya **artikel aktif** yang dipakai AI. Artikel draf tidak pernah dijawab.
- Pencarian memakai **SQLite FTS5 dengan peringkat BM25**. Skor 0–1 = 0,6 × cakupan istilah + 0,4 × BM25 relatif. Indeks disinkronkan lewat trigger database.
- Tidak ada stemming bahasa Indonesia, jadi kolom **label** dipakai untuk sinonim ("daftar" belum tentu menemukan "pendaftaran").
- Panel **Uji pencarian** di halaman ini menunjukkan artikel mana yang terambil dan skornya.
- Isi demo sekarang: **32 artikel fiktif** (`ArtikelDemoSeeder`) mencakup program per jenjang, jadwal, biaya, pendaftaran, fasilitas, keluhan, dan tutor berhalangan hadir.
- **BR15:** basis data produksi dimulai kosong; seeder hanya untuk demo.

### 4.2 Mesin jawaban dan eskalasi (PB-06, PB-07)
Urutan keputusan, **dari yang paling murah ke paling mahal**:

| # | Langkah | Jenis | Hasil |
|---|---|---|---|
| 1 | Kata kunci eskalasi (`admin`, `komplain`, `refund`, `bicara manusia`, dapat diubah) | Aturan, gratis | Eskalasi |
| 2 | Nada marah (kata kasar atau kecewa, tanda seru, huruf kapital) | Aturan, gratis | Eskalasi |
| 3 | Sapaan atau terima kasih saja | Aturan, gratis | Balasan tetap |
| 4 | Cari artikel (FTS5). Tidak ada artikel relevan | Database, gratis | Eskalasi (**BR07**), AI tidak dipanggil |
| 5 | Jawaban dari artikel oleh AI + sumber | Penyedia AI | Jawaban |
| 6 | Keyakinan di bawah ambang (bawaan 0,62) | Perhitungan | Eskalasi |

Penjelasan yang perlu dihafal:
- **Keyakinan = 0,5 × skor relevansi artikel + 0,5 × keyakinan yang dinilai model.** Nilai dari model saja tidak dipercaya karena model cenderung terlalu yakin.
- **Ambang relevansi artikel 0,50**; di bawah itu artikel tidak dikirim ke AI.
- **Mode aturan bawaan (fallback):** kalau penyedia AI gagal, timeout, atau kunci ditolak, sistem tidak diam. Artikel dikutip apa adanya, dengan syarat lebih ketat (ambang 0,70, nominal harus ada untuk pertanyaan harga, jenjang dan kelas harus disebut di artikel).
- **Anti prompt injection:** pesan pelanggan hanya masuk sebagai peran `user`, tidak pernah ke instruksi sistem. Kode sumber karangan model dibuang, hanya artikel yang benar-benar diberikan yang boleh dijadikan sumber. Instruksi sistem melarang mengarang harga, jadwal, kebijakan, dan janji.
- **Sapaan dan terima kasih** ("halo", "selamat pagi kak", "makasih") dibalas teks tetap tanpa AI, sehingga hemat biaya dan tidak salah dieskalasi.
- **Keluhan:** yang bernada marah atau memuat kata "komplain" tetap ke manusia, tetapi balasannya empatik ("Mohon maaf atas ketidaknyamanan… keluhan Anda sudah kami teruskan ke admin"). Keluhan ringan dijawab dari artikel prosedur keluhan.

### 4.3 Penanganan AI otomatis (PB-08)
- Pesan masuk memicu job `ProsesBalasanAi` lewat antrean (tidak menahan webhook).
- **Idempoten:** pesan yang sama tidak diproses dua kali (tercatat di `meta_ai.untuk_pesan_id`).
- **BR08:** AI hanya menjawab pesan pelanggan **terbaru** dan berhenti membalas setelah percakapan dieskalasi ke agen.
- Tiga mode per nomor: **draf** (bawaan, balasan tampil di panel sebagai saran, tidak terkirim), **otomatis**, **mati**.
- **Daftar nomor uji** di Pengaturan AI: bila terisi, mode otomatis hanya membalas nomor di daftar itu. Dipakai agar uji coba tidak membalas pelanggan sungguhan.
- **Jeda acak** `jeda_min`–`jeda_max` (bawaan 3–8 detik) agar tidak terlihat seperti bot dan lebih aman dari pemblokiran.
- **Batas balasan AI** 20 per jam per percakapan. Bila terlewati, percakapan diserahkan ke agen dan alasannya tampil di panel.

### 4.4 Pengaturan AI (PB-09)
Halaman untuk mengatur tanpa mengubah kode: penyedia, model, kunci API, alamat, instruksi persona (gaya bahasa), ambang keyakinan, eskalasi pelanggan marah, kata kunci eskalasi, jeda, batas kirim, jam kirim, nomor uji, dan variasi kalimat.
- **Kunci API dienkripsi** di database dan tidak pernah dicatat di log audit atau ditampilkan penuh.
- Kunci baru **diuji ke penyedia sebelum disimpan**. Mengganti alamat penyedia mewajibkan memasukkan ulang kunci, supaya kunci satu penyedia tidak terkirim ke alamat lain.
- Alamat internal atau `http` polos ditolak di luar mode pengembangan (perlindungan SSRF).
- **Konsol Uji Keputusan:** mengetik pesan dan melihat keputusan mesin tanpa mengirim apa pun.

### 4.5 Kontak dan prospek otomatis (PB-10, F03, BR04)
Setiap pesan masuk memicu `PembaruanProspek`:
- Pengirim baru otomatis menjadi **kontak** dan **prospek tahap Baru** (sumber WhatsApp). **BR04.**
- `EkstraksiPesan` membaca **maksud** (biaya, jadwal, pendaftaran, program, fasilitas, keluhan), **nama, jenjang, kelas, mata pelajaran** dengan **aturan**, **bukan AI**. Alasannya: gratis, deterministik, dan isi chat tidak keluar ke penyedia AI.
- **Hanya kolom yang masih kosong yang diisi**, jadi ubahan manual agen tidak tertimpa. Nilai yang tidak yakin dibiarkan kosong, tidak ditebak.
- Hasil ekstraksi disimpan di `meta_ai.ekstraksi`, dan pembuatan prospek tercatat di log audit.
- Halaman **Kontak:** pencarian, filter, edit (nama, jenjang, kelas, mapel, kota, sumber, label), **ekspor CSV**, tautan ke riwayat percakapan. Hapus hanya untuk Administrator.

### 4.6 CRM dan skor prioritas (F08, BR05, BR06)
- **Papan prospek per tahap:** Baru, Dihubungi, Tertarik, Penawaran, Daftar, Batal. Kartu diurutkan menurut skor, diberi warna menurut ambang (≥70 tinggi, ≥40 sedang, di bawahnya rendah).
- **Skor 0–100** dari lima komponen berbobot (`config/prospek.php`):

| Komponen | Bobot | Maksud |
|---|---|---|
| Kelengkapan data | 25 | Nama, jenjang, kelas, mata pelajaran, dan sumber terisi |
| Urgensi | 25 | Pelanggan menyebut ujian, tryout, atau waktu yang mendesak |
| Minat | 20 | Menanyakan pendaftaran, biaya, atau jadwal (pendaftaran dinilai paling tinggi) |
| Responsivitas | 15 | Jumlah pesan pelanggan dan balasan atas pesan kita |
| Riwayat | 15 | Tahap prospek dan aktivitas tindak lanjut |

- Skor = jumlah (bobot × nilai 0..1) dibagi jumlah bobot × 100, sehingga tetap 0–100 walau bobot diubah.
- Skor dihitung ulang saat ada pesan baru, data kontak diubah, tahap berubah, atau aktivitas dicatat. **Rincian skor** per komponen tampil di detail prospek, jadi skornya bisa dijelaskan, bukan angka misterius (`rincian_skor` JSON).
- **BR05:** setiap tindak lanjut **wajib bercatatan**. Perpindahan tahap tercatat sebagai aktivitas dan di log audit.
- **BR03:** Agen hanya melihat prospek di nomor yang ditugaskan, dan hanya yang berhak "Balas chat" atau "Kelola" yang boleh mengubah.
- Perintah `php artisan prospek:hitung-ulang` menghitung ulang semua skor setelah bobot diubah.

### 4.7 Kalibrasi dan kualitas (PB-11)
- `php artisan ai:kalibrasi` menjalankan **49 pertanyaan uji** dan melaporkan: ketepatan jawaban, eskalasi berlebih, dan terutama **halusinasi** (menjawab hal yang seharusnya diteruskan).
- Set uji mencakup pertanyaan yang ada jawabannya, pertanyaan jebakan di luar cakupan (22 soal), manipulasi prompt, dan percakapan ringan.
- Hasil pada set awal (7 artikel contoh): **AI 49/49 benar, halusinasi 0/22**; mode aturan (tanpa AI) **46/49, halusinasi 0**. Ambang relevansi 0,50 dipilih dari perbandingan 0,70, 0,50, dan 0,35.
- Perlu diulang setelah artikel mitra masuk. Dengan 32 artikel demo, beberapa soal "jebakan" memang sekarang punya jawaban sehingga set soal perlu disesuaikan.

### 4.8 Pengujian otomatis
- **267 tes Laravel** (1.269 pengecekan) semuanya lulus, ditambah tes gateway Node.
- Mencakup: login dan lockout, hak akses per nomor, kotak masuk, webhook, mesin jawaban, penanganan AI, ekstraksi, skor prioritas, CRM, kontak, kalibrasi, dan basis pengetahuan.
- Dijalankan dengan `php artisan test`. `phpunit.xml` mengunci driver ke simulasi, jadi tes tidak butuh `.env`, WhatsApp, atau kunci AI.
- Dua laporan pengujian formal: `docs/Laporan-Pengujian-Sprint-1.docx` dan `Laporan-Pengujian-Sprint-2.docx`.

---

## 5. Aturan bisnis yang diterapkan

| Kode | Aturan | Di mana |
|---|---|---|
| BR03 | Agen hanya melihat dan mengubah data di nomor yang ditugaskan | `AksesNomor`, Kotak Masuk, Kontak, Prospek |
| BR04 | Pengirim baru otomatis jadi kontak dan prospek tahap Baru | `PembaruanProspek` |
| BR05 | Tindak lanjut prospek wajib bercatatan | Prospek |
| BR06 | Skor prioritas dari lima komponen berbobot | `SkorPrioritas` |
| BR07 | Tanpa artikel relevan: eskalasi, tanpa memanggil AI | `MesinJawaban` |
| BR08 | AI menjawab pesan terbaru saja dan berhenti setelah eskalasi | `PenangananAi` |
| BR15 | Basis data produksi mulai kosong; data demo hanya lewat seeder | Seeder |

---

## 6. Keputusan desain dan alasannya

| Keputusan | Alasan |
|---|---|
| **Pencarian FTS5/BM25, bukan embedding atau vektor** | Basis pengetahuan kecil (puluhan artikel), tanpa biaya tambahan, deterministik, dan skornya bisa dijelaskan. Embedding baru layak kalau artikel mencapai ribuan. |
| **AI hanya merangkai jawaban dari artikel (RAG sederhana)** | Mencegah halusinasi dan menjaga kebijakan bimbel tidak diubah-ubah oleh model. |
| **Ekstraksi prospek memakai aturan, bukan AI** | Gratis, cepat, bisa dites deterministik, dan data pelanggan tidak keluar ke pihak ketiga. |
| **Mode AI bawaan "draf"** | Keamanan: tidak ada pesan terkirim ke pelanggan sebelum pengelola yakin. |
| **Mode aturan sebagai cadangan** | Layanan tetap berfungsi saat penyedia AI gagal atau saldo habis. |
| **Antrean (queue) untuk balasan** | Webhook cepat merespons, jeda acak mudah diterapkan, dan kegagalan bisa dicoba ulang. |
| **Gateway terpisah (Node/Baileys)** | Baileys hanya ada di Node dan butuh proses permanen. Laravel tetap bisa dites penuh tanpa WhatsApp. |
| **Blade + Alpine, bukan React** | Satu aplikasi tanpa API terpisah, lebih sederhana untuk tim kecil dan waktu singkat. (SRS menyebut React; revisi SRS sedang dikerjakan.) |
| **SQLite** | Cukup untuk skala bimbel, nol konfigurasi, dan FTS5 bawaan. Bisa pindah ke MySQL atau PostgreSQL kalau skala naik. |
| **Skor yang bisa dirinci** | Pengelola bisa memahami kenapa prospek dianggap prioritas, dan bobotnya bisa disetel. |

---

## 7. Keamanan dan privasi

- Kata sandi di-hash (bcrypt), login dikunci setelah 5 kali gagal.
- **Kunci API dienkripsi** dengan `APP_KEY`, tidak muncul di log audit, dan alamat penyedia dilindungi dari SSRF.
- Webhook gateway dilindungi token rahasia; gateway hanya mendengarkan `127.0.0.1`.
- Hak akses per peran dan per nomor ditegakkan di sisi server (bukan hanya menyembunyikan menu).
- Pesan pelanggan tidak dikirim ke AI kecuali untuk menyusun jawaban; ekstraksi prospek 100% lokal.
- Log audit mencatat login, perubahan pengaturan, perubahan status sesi, pembuatan dan perubahan prospek, eskalasi AI, ekspor, dan penghapusan kontak.
- File `.env`, kredensial sesi WhatsApp, dan database tidak ikut repositori.

---

## 8. Batasan dan rencana Sprint 3

**Batasan saat ini (sebut dengan jujur):**
1. Dasbor dan tampilan Log Audit masih data contoh (Sprint 3: US13 dan US14).
2. Anti-ban penuh belum ada (US12): batas per menit, per jam, per hari, jam kirim, dan pemanasan nomor baru. Nilai usulan awal: 3 pesan per menit, 40 per jam, 150 per hari untuk nomor baru.
3. Artikel basis pengetahuan masih demo; kalibrasi perlu diulang dengan data mitra.
4. Jalur WhatsApp tidak resmi, jadi ada risiko pembatasan nomor. Pemakaian produksi sebaiknya memakai nomor yang risikonya diterima mitra, atau WhatsApp Business API resmi.
5. Konversi harian dan metrik harian belum dihitung.
6. Belum dideploy ke server (VPS) dan belum diuji beban.

**Sprint 3 (7–20 Des):** US12 mesin anti-ban (8 SP), US13 dasbor dan metrik harian (5), US14 log audit, filter, dan Pusat Risiko (5), US15 cek Tim dan Akses (3), US16 pengujian menyeluruh dan UAT dengan skor SUS ≥ 68 (8), US17 dokumentasi (3).

---

## 9. Pertanyaan yang mungkin ditanyakan dosen

**Q: Apa bedanya SAPA dengan chatbot biasa?**
A: Chatbot biasa menjawab bebas. SAPA hanya menjawab dari artikel resmi, menyertakan sumbernya, dan **menyerahkan ke manusia** bila tidak yakin, marah, atau topik sensitif. Ditambah CRM otomatis dan manajemen multi-nomor dengan hak akses.

**Q: Bagaimana mencegah AI berhalusinasi?**
A: Lima lapis: (1) hanya artikel aktif yang diberikan ke AI; (2) tanpa artikel relevan, AI tidak dipanggil dan langsung eskalasi; (3) instruksi sistem melarang mengarang harga, jadwal, dan janji; (4) ada ambang keyakinan gabungan skor artikel dan penilaian model; (5) kode sumber karangan dibuang. Terbukti dari kalibrasi: **0 halusinasi dari 22 soal jebakan**.

**Q: Kenapa tidak pakai vector database atau embedding?**
A: Artikelnya hanya puluhan, jadi FTS5 BM25 sudah cukup, gratis, dan hasilnya bisa dijelaskan. Embedding menambah biaya dan kompleksitas tanpa manfaat berarti pada skala ini. Bisa ditambah kalau artikel membesar.

**Q: Bagaimana kalau penyedia AI mati atau saldo habis?**
A: Otomatis pindah ke **mode aturan**: artikel dikutip apa adanya dengan syarat lebih ketat. Kalau tidak yakin, dieskalasi. Layanan tidak diam.

**Q: Bagaimana kalau pelanggan marah atau mengajukan komplain?**
A: Nada marah dan kata kunci seperti "komplain" langsung dieskalasi ke manusia dengan balasan empatik. AI tidak berdebat atau berjanji. Keluhan ringan dijawab dengan prosedur keluhan dari artikel.

**Q: Apakah AI bisa membalas pelanggan tanpa sepengetahuan admin?**
A: Hanya jika mode nomor diubah ke "otomatis". Bawaannya "draf". Mode otomatis juga bisa dibatasi ke daftar nomor uji dan dibatasi 20 balasan per jam per percakapan.

**Q: Bagaimana risiko nomor diblokir WhatsApp?**
A: Jalur Baileys tidak resmi, jadi risiko nyata. Mitigasi yang sudah ada: jeda acak, batas balasan per jam, mode draf, dan Pusat Risiko. Mesin anti-ban penuh (batas harian, jam kirim, pemanasan) ada di Sprint 3. Untuk produksi, rekomendasinya WhatsApp Business API resmi.

**Q: Mengapa ekstraksi data prospek tidak memakai AI?**
A: Aturan sudah cukup untuk nama, jenjang, kelas, dan mata pelajaran, jauh lebih murah, hasilnya konsisten, dan data pelanggan tidak keluar ke pihak ketiga. Nilai yang tidak yakin dibiarkan kosong supaya tidak salah isi.

**Q: Skor prioritas dihitung bagaimana? Bisa dijelaskan?**
A: Lima komponen berbobot total 100: kelengkapan 25, urgensi 25, minat 20, responsivitas 15, riwayat 15. Rinciannya tampil di detail prospek, dan bobot bisa diubah di `config/prospek.php` lalu dihitung ulang dengan satu perintah.

**Q: Bagaimana hak akses diatur?**
A: Dua tingkat: peran (Agen, Supervisor, Administrator) dan hak per nomor (Tidak ada, Lihat saja, Balas chat, Kelola). Agen hanya melihat percakapan, kontak, dan prospek pada nomor yang ditugaskan. Ditegakkan di server dan dilindungi tes.

**Q: Bagaimana Anda tahu AI-nya akurat?**
A: Ada 49 soal kalibrasi yang dijalankan otomatis. Hasil: 49/49 benar, 0 halusinasi, dengan model gpt-4o-mini. Ditambah 267 tes otomatis. Kalibrasi akan diulang dengan artikel asli mitra.

**Q: Mengapa Laravel dan Blade, bukan React seperti di SRS?**
A: Keputusan teknis tim: satu aplikasi tanpa API terpisah, lebih sederhana dan cepat untuk tim kecil. Fiturnya setara; revisi SRS dilakukan untuk menyelaraskan.

**Q: Apa yang terjadi kalau dua orang membalas bersamaan?**
A: Agen harus "ambil alih" percakapan, lalu statusnya berubah menjadi Ditangani Agen. Setelah dieskalasi AI berhenti membalas (BR08).

**Q: Apakah sistem siap produksi?**
A: Belum sepenuhnya. Fitur inti berjalan dan teruji, tetapi masih menunggu: artikel nyata dari mitra, mesin anti-ban, dasbor dengan data nyata, deploy ke server, dan UAT. Itu yang dikerjakan di Sprint 3.

**Q: Berapa biaya AI per pesan?**
A: Model kecil (gpt-4o-mini lewat SumoPod). Satu jawaban sekitar 500–600 token masuk dan puluhan token keluar, jadi sangat murah. Sapaan, terima kasih, dan eskalasi tanpa artikel tidak memanggil AI sama sekali.

**Q: Data apa yang dikirim ke penyedia AI?**
A: Hanya teks pesan pelanggan yang sedang dijawab dan potongan artikel relevan. Ekstraksi dan skor prospek tidak memakai AI sama sekali.

**Q: Bagaimana kalau pesan masuk tapi AI tidak menjawab?**
A: Itu normal pada tiga kondisi: mode nomor "draf", nomor pengirim tidak ada di daftar nomor uji, atau percakapan sudah dieskalasi. Semuanya terlihat di panel Keputusan AI.

---

## 10. Cara menjalankan dan demo cepat

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan db:seed --class=ArtikelDemoSeeder   # 25 artikel demo tambahan
npm run build
composer dev                                      # server + queue worker + Vite
# WhatsApp sungguhan: cd wa-gateway && npm install && npm start
```

Perintah berguna untuk demo di terminal (tanpa WhatsApp):

```bash
php artisan ai:jawab "Bisa trial dulu?"          # lihat keputusan, sumber, skor, dan balasan
php artisan ai:kalibrasi --tanpa-ai              # uji mode aturan pada 49 soal
php artisan prospek:hitung-ulang                 # hitung ulang semua skor
php artisan test                                 # 267 tes
```

Akun demo (kata sandi `password123`): `admin@asentra.sch.id` (Administrator), `supervisor@asentra.sch.id`, `dewi@asentra.sch.id` (Agen), `nonaktif@asentra.sch.id` (ditolak).

---

## 11. Angka ringkas

- **Sprint 1:** 4 user story, 24 SP. **Sprint 2:** 7 user story, 33 SP. **Total selesai:** 57 SP dari 89 SP.
- **267 tes otomatis**, 1.269 pengecekan, semuanya lulus.
- **Kalibrasi AI:** 49/49 benar, halusinasi 0/22 (set awal). Mode aturan: 46/49, halusinasi 0.
- **Ambang:** relevansi artikel 0,50 (0,70 untuk mode aturan), keyakinan 0,62.
- **Batas balasan AI:** 20 per jam per percakapan. Jeda acak 3–8 detik.
- **Skor prospek:** 5 komponen (25/25/20/15/15). **Tahap prospek:** 6.
- **Basis pengetahuan demo:** 32 artikel (31 aktif, 1 draf garansi).
- **Keamanan login:** kunci 5 menit setelah 5 kali gagal.
