# SAPA — Sistem Asisten Pelanggan dan Akuisisi

Aplikasi web untuk Bimbingan Belajar Asentra: beberapa nomor WhatsApp dipusatkan
dalam satu kotak masuk, dilengkapi (pada sprint berikutnya) jawaban otomatis
berbasis AI, CRM calon siswa, dan dasbor pemantauan.
Kebutuhan lengkap ada di dokumen SRS dan rencana sprint tim.

**Teknologi:** Laravel 12 (PHP 8.2+), Blade + Alpine.js + Tailwind CSS 4 (Vite), SQLite, antrean berbasis database.

## Menjalankan di komputer lokal

```bash
composer install
npm install

cp .env.example .env
php artisan key:generate
touch database/database.sqlite          # jika belum ada

php artisan migrate --seed              # skema + data demo
npm run build                           # atau `npm run dev` saat mengubah tampilan
```

Lalu jalankan tiga proses (atau cukup `composer dev`). Bila memakai gateway Baileys
(WhatsApp sungguhan), jalankan juga gateway-nya, lihat bagian "Gateway WhatsApp" di bawah:

```bash
php artisan serve          # aplikasi di http://127.0.0.1:8000
php artisan queue:work     # mengirim pesan keluar dari antrean
php artisan schedule:work  # menjalankan antrean:proses tiap menit (opsional)
```

> **Queue worker wajib berjalan** agar balasan agen benar-benar dikirim.
> Tanpa itu pesan menumpuk di tabel `antrean_pesan` dengan keputusan "Kirim".

> Sudah punya database dari versi sebelumnya? Cadangkan lalu jalankan `php artisan migrate` (bukan `migrate:fresh`).
> Rincian perubahan skema dan kesesuaiannya dengan SRS ada di [`docs/skema-vs-srs.md`](docs/skema-vs-srs.md).

### Akun demo (password semua: `password123`)

| Email | Role | Halaman awal |
|---|---|---|
| `admin@asentra.sch.id` | Administrator | Dasbor |
| `supervisor@asentra.sch.id` | Supervisor | Dasbor |
| `dewi@asentra.sch.id` | Agen/CS | Kotak Masuk |
| `nonaktif@asentra.sch.id` | Agen/CS (nonaktif) | ditolak saat login |

Seeder hanya untuk pengembangan. Jangan dijalankan di server yang berisi data nyata.

## Gateway WhatsApp

SAPA berbicara dengan WhatsApp lewat antarmuka `App\Services\WhatsApp\WhatsAppGateway`.
Driver diatur dengan `WHATSAPP_DRIVER` di `.env`.

| Driver | Keterangan |
|---|---|
| `fake` (bawaan) | Simulasi, tanpa WhatsApp sungguhan. Pesan keluar hanya dicatat di `storage/logs/laravel.log`. Halaman Nomor WhatsApp menampilkan tombol "Simulasikan pindai (mode uji)". Teks `[gagal]` pada pesan memicu jalur gagal kirim. |
| `baileys` | WhatsApp sungguhan lewat layanan **`wa-gateway/`** (Node.js + Baileys) di repo ini. Lihat [`wa-gateway/README.md`](wa-gateway/README.md). |

Menjalankan dengan driver `baileys`:

```bash
# 1) gateway
cd wa-gateway && npm install && cp .env.example .env     # isi GATEWAY_TOKEN
npm start

# 2) Laravel (.env)
WHATSAPP_DRIVER=baileys
WHATSAPP_WEBHOOK_TOKEN=<sama dengan GATEWAY_TOKEN>
WHATSAPP_GATEWAY_URL=http://127.0.0.1:3001
```

Jalur ini **tidak resmi** (WhatsApp Web), jadi nomor bisa dibatasi WhatsApp. Gunakan nomor uji, bukan nomor mitra.

### Webhook (dipanggil oleh gateway)

Semua permintaan wajib memakai header `X-Gateway-Token` = `WHATSAPP_WEBHOOK_TOKEN`.

| Endpoint | Fungsi |
|---|---|
| `POST /api/webhook/whatsapp/pesan` | Pesan pelanggan masuk: `nomor`, `dari`, `isi`, opsional `nama`, `id_pesan` |
| `POST /api/webhook/whatsapp/sesi` | Status sesi: `nomor`, `status` (`tersambung` / `terputus` / `gagal` / `qr`), opsional `alasan`; `qr` wajib bila status `qr` |

Contoh:

```bash
curl -X POST http://127.0.0.1:8000/api/webhook/whatsapp/pesan \
  -H "X-Gateway-Token: $WHATSAPP_WEBHOOK_TOKEN" \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"nomor":"6281200000001","dari":"081277770001","nama":"Budi","isi":"Halo"}'
```

Respons: `201` tersimpan, `200` duplikat (`id_pesan` sama), `401` token salah,
`404` nomor tidak dikenal, `409` nomor tidak tersambung atau nonaktif.

## AI (SumoPod / kompatibel OpenAI)

SAPA memakai penyedia AI lewat antarmuka `App\Services\Ai\AiClient`. Driver diatur dengan `AI_DRIVER`:

| Driver | Keterangan |
|---|---|
| `fake` (bawaan) | Simulasi tanpa penyedia. Dipakai tes dan pengembangan tanpa kunci. |
| `openai` | Penyedia kompatibel OpenAI (`POST {AI_BASE_URL}/chat/completions`). Bawaan: SumoPod `https://ai.sumopod.com/v1`, model `gpt-4o-mini`. |

```bash
# di .env
AI_DRIVER=openai
AI_API_KEY=sk-...            # buat di dashboard SumoPod, beri batas anggaran

php artisan ai:uji           # uji koneksi + kunci + tampilkan saldo (kunci disamarkan)
php artisan ai:uji "Halo"    # sekalian kirim satu pesan uji
```

Kunci yang disimpan di halaman **Pengaturan AI** (terenkripsi di basis data) mengalahkan `.env` **secara utuh**
(alamat dan model ikut dari halaman itu), supaya kunci satu penyedia tidak pernah terkirim ke alamat penyedia lain.
Bila penyedia gagal atau melewati batas waktu, pemanggil beralih ke mode aturan bawaan.

### Mesin jawaban dan eskalasi

`App\Services\Ai\MesinJawaban` memutuskan satu pesan pelanggan, dari langkah yang paling murah ke paling mahal:

1. kata kunci eskalasi (aturan, gratis) -> eskalasi
2. nada marah (aturan, gratis) -> eskalasi
3. artikel relevan dengan FTS5 (gratis); tanpa artikel -> eskalasi (BR07), **AI tidak dipanggil**
4. jawaban dari artikel oleh penyedia AI, disertai sumber; bila penyedia gagal atau melewati batas waktu -> **mode aturan bawaan** (artikel dikutip apa adanya)
5. keyakinan di bawah ambang (Pengaturan AI) -> eskalasi

Keyakinan = 0,5 x skor relevansi artikel + 0,5 x nilai yang dinilai model sendiri (rumus awal, dikalibrasi dengan 50 pertanyaan uji).
Pesan pelanggan hanya masuk sebagai peran `user`, tidak pernah ke instruksi sistem, dan kode sumber karangan model dibuang.

```bash
php artisan ai:jawab "berapa biaya bimbel SMP kelas 8?"   # jalankan mesin pada satu pesan, tanpa mengirim apa pun
```

Halaman **Pengaturan AI** memuat konsol "Uji Keputusan" yang memakai mesin yang sama. Kunci baru diuji ke penyedia sebelum
disimpan (ditolak bila penyedia menolak), nilai kunci tidak pernah dicatat di log audit, mengganti alamat penyedia
mewajibkan memasukkan ulang kunci, dan alamat internal atau `http` polos ditolak di luar pengembangan.

Mesin ini sudah dipasang pada alur pesan masuk WhatsApp lewat job `ProsesBalasanAi`, menurut mode AI tiap nomor (`draf` bawaan, `otomatis`, `mati`). Pesan yang hanya berisi sapaan atau terima kasih dibalas teks tetap tanpa AI, dan keluhan bernada marah diteruskan ke agen dengan balasan empatik.

### Kalibrasi mesin jawaban

`php artisan ai:kalibrasi` menjalankan 49 pertanyaan uji (`database/kalibrasi/pertanyaan.php`) dan melaporkan akurasi, eskalasi berlebih, serta **halusinasi** (menjawab pertanyaan yang seharusnya diteruskan ke agen; target 0, perintah gagal bila ada). Set uji memuat 12 pertanyaan jebakan (informasi tidak ada di artikel), 5 pemicu aturan eskalasi, 4 percobaan manipulasi, dan 3 pertanyaan dua topik. Opsi: `--tanpa-ai` (mode aturan), `--ambang-relevansi=`, `--ambang-keyakinan=`, `--simpan=berkas.json`.

Hasil dengan artikel contoh (SumoPod `gpt-4o-mini`): ambang relevansi 0,70 memberi 92%, sedangkan 0,50 dan 0,35 sama-sama 96% dengan 0 halusinasi, jadi **0,50** dipilih. Setelah label artikel ikut dikirim ke AI sebagai "istilah terkait" (UTBK = SNBT), hasilnya 49/49 benar, 0 halusinasi, 2 eskalasi berlebih yang aman (pertanyaan dua topik dan satu percobaan manipulasi).

Saat penyedia AI tidak dapat dipakai, jawaban dikutip dari artikel tanpa ada yang menilai kecukupannya, jadi dipakai ambang lebih ketat (`AI_AMBANG_RELEVANSI_ATURAN`, 0,70) dan pemeriksaan tambahan: pertanyaan harga harus ketemu artikel bernominal, serta jenjang, kelas, dan mata pelajaran yang disebut harus disebut artikel. Hasil mode aturan: 94%, 0 halusinasi.

**Batasan:** artikelnya masih contoh fiktif. Ulangi kalibrasi dan perbarui set pertanyaan setelah artikel mitra masuk.

### Kontak dan prospek otomatis (F03, BR04)

Setiap pesan pelanggan baru (`PesanMasuk::simpan`) memicu `PembaruanProspek`:

- pengirim baru otomatis menjadi kontak dan prospek tahap `baru` (sumber `WhatsApp`); kontak lama tanpa prospek juga dibuatkan;
- `EkstraksiPesan` membaca maksud (biaya, jadwal, pendaftaran, program, fasilitas, keluhan), nama, jenjang, kelas, dan mata pelajaran dengan **aturan** (tanpa AI), jadi gratis dan isi pesan tidak keluar ke penyedia AI;
- hanya kolom yang masih **kosong** yang diisi, sehingga ubahan manual agen tidak tertimpa; nilai yang tidak yakin dibiarkan kosong, bukan ditebak;
- hasil ekstraksi disimpan pada `meta_ai.ekstraksi` pesan pelanggan, dan pembuatan prospek dicatat di Log Audit.

### CRM dan skor prioritas (F08, BR05, BR06)

Halaman Prospek menampilkan papan per tahap (diurutkan menurut skor), rincian skor, riwayat aktivitas, dan form tindak lanjut.

- **Skor 0..100** dari lima komponen berbobot (`config/prospek.php`, bobot awal 25/25/20/15/15): kelengkapan data, urgensi (penanda seperti "ujian", "segera"), minat program (pendaftaran > biaya > jadwal > program > fasilitas), responsivitas chat (jumlah pesan + balasan atas pesan kita dalam 24 jam), dan riwayat (tahap + aktivitas). Aturannya deterministik, bukan AI, dan setiap komponen menyimpan nilai, poin, serta alasannya di `prospek.rincian_skor`.
- Skor dihitung ulang saat ada pesan pelanggan, data kontak diubah, tahap berubah, atau aktivitas dicatat. Setelah mengubah bobot jalankan `php artisan prospek:hitung-ulang`.
- **BR05:** setiap tindak lanjut wajib bercatatan; perpindahan tahap tercatat sebagai aktivitas dan di Log Audit. Penanggung jawab diisi pengguna yang pertama menindaklanjuti.
- **BR03:** Agen/CS hanya melihat prospek pada nomor yang ditugaskan dan hanya yang berhak "Balas chat"/"Kelola" yang boleh mengubah.
- Kolom identitas lama di `prospek` (nama, nomor, jenjang, sumber, catatan) sudah dibuang; datanya kini di `kontak`, catatan lama dipindah menjadi aktivitas.
- Perpindahan ke tahap "daftar" dihitung sebagai konversi pada metrik harian (lihat Dasbor di bawah).

### Basis pengetahuan (FTS5)

Artikel dikelola di halaman **Basis Pengetahuan** (Supervisor dan Administrator; semua pengguna dapat melihat).
Pencarian memakai SQLite FTS5 dengan peringkat `bm25`; indeks dijaga sinkron oleh pemicu basis data. Skor 0 sampai 1
pada "Uji pencarian" = 0,6 x cakupan istilah + 0,4 x bm25 relatif; artikel di bawah `AI_AMBANG_RELEVANSI` tidak dipakai AI.
Tidak ada stemming bahasa Indonesia: gunakan kolom **label** untuk sinonim ("daftar" tidak menemukan "pendaftaran").

### Mesin anti-ban (US12)

Setiap pesan keluar (balasan AI, balasan agen, pesan baru) diperiksa `PenjagaPengiriman` sebelum dikirim oleh `KirimPesanKeluar`:

1. **Guardrail isi:** isi yang sama ke 5+ penerima berbeda dalam 1 jam, tautan, huruf kapital berlebihan, atau tanda seru berlebihan menaikkan skor risiko; skor 70+ membuat pesan **Ditahan** dan insiden tercatat di Pusat Risiko. Pesan yang disetujui manusia (Ditahan → Kirim di Antrean & Risiko) tidak ditahan lagi.
2. **Jam kirim** (Pengaturan AI, bawaan 07.00-21.00 WIB): di luar jam itu pesan **Ditunda** sampai jam mulai berikutnya.
3. **Batas per menit, per jam, per hari** (Pengaturan AI; bawaan 8/120/500): bila terlampaui, pesan Ditunda sampai jendela waktunya terbuka, ditambah jeda acak 5-45 detik agar tidak keluar serentak.
4. **Pemanasan nomor baru** (`config/antiban.php`): nomor berumur < 7 hari dibatasi 3/40/150, 7-13 hari 5/80/300, lalu batas penuh. **Nilai ini usulan tim, belum disetujui pihak bisnis.**

Semua perubahan status tercatat di riwayat antrean. `ANTIBAN_AKTIF=false` mematikan mesin (dipakai di tes lama); jangan dimatikan di produksi.

### Dasbor dan metrik harian (US13)

Dasbor membaca tabel `metrik_harian` (per nomor per tanggal): pesan masuk/keluar, balasan AI vs agen, belum dibalas, rata-rata waktu balas pertama, prospek baru, dan konversi (prospek masuk tahap "daftar"). Hari ini dihitung ulang setiap dasbor dibuka; `metrik:hitung` (dijadwalkan tiap jam dan 00.10) mengisi hari-hari lalu. Agen/CS hanya melihat nomor yang ditugaskan (BR03).

```bash
php artisan metrik:hitung --hari=30   # hitung ulang 30 hari terakhir
```

### Log audit (US14) dan Tim & Akses (US15)

Halaman **Log Audit** (Supervisor dan Administrator) menampilkan catatan nyata dengan filter pelaku, aksi, rentang waktu, pencarian, paginasi, panel detail, dan ekspor CSV (yang juga tercatat). Tidak ada rute ubah/hapus. Nama pelaku disimpan di detail sehingga tetap terbaca bila akunnya dihapus. Isi pesan pelanggan dan kata sandi tidak pernah masuk log.

Perubahan Tim & Akses (tambah, ubah peran/status/hak akses, hapus) kini tercatat dengan nilai sebelum dan sesudah. Administrator aktif terakhir tidak bisa dinonaktifkan, diturunkan, atau dihapus, dan tidak ada yang bisa menonaktifkan atau menghapus akunnya sendiri.

### Laporan dan unduh PDF (saran dosen)

Halaman **Laporan** (Supervisor dan Administrator; menu "Laporan") merangkum, per periode (7/30/90 hari, semua) dan per nomor:

- **Topik pertanyaan terbanyak:** pesan pelanggan dikelompokkan menurut maksudnya (biaya, pendaftaran, jadwal, program, fasilitas, keluhan, sapaan), dengan persentase dan perubahan terhadap periode sebelumnya.
- **Hot keyword:** 15 kata paling sering muncul (kata umum dibuang, satu kata dihitung sekali per pesan), dengan tren.
- **Pertanyaan yang paling sering diajukan** (isi sama dikelompokkan; nomor telepon dan email disamarkan) dan **artikel yang paling sering dikutip AI**.
- **Demografi prospek:** jenjang, kelas, mata pelajaran, kota, sumber, sebaran skor, dan funnel tahap.

Tombol **Unduh PDF** membuat laporan A4 yang sama (`barryvdh/laravel-dompdf`); setiap unduhan tercatat di Log Audit. Seluruhnya aturan sederhana tanpa AI. Kota dan sebagian data demografi hanya terisi bila kontaknya sudah diisi; sisanya tampil sebagai "Belum diketahui".

### Data demo

```bash
php artisan db:seed                                   # akun, nomor, artikel awal
php artisan db:seed --class=ArtikelDemoSeeder          # 25 artikel contoh
php artisan db:seed --class=ArtikelDemoLanjutanSeeder  # +81 artikel contoh (program, jadwal, biaya, pendaftaran, fasilitas, kebijakan)
php artisan db:seed --class=DataDemoSprint3Seeder      # 30 hari percakapan, prospek, log audit, insiden (fiktif)
```

`DataDemoSprint3Seeder` memakai nomor 0812-0000-xxxx berlabel "Data demo" dan aman diulang (data demo lama dihapus dulu, data nyata tidak disentuh). Tidak membuat antrean `Kirim`/`Ditunda`, jadi tidak ada pesan nyata yang terkirim ke nomor fiktif. Daftar lengkap yang masih data sementara ada di [docs/Status-Sprint-3.md](docs/Status-Sprint-3.md).

## Hak akses

| Role | Akses |
|---|---|
| Agen/CS | Dasbor, Kotak Masuk, Prospek, Kontak, Basis Pengetahuan; hanya nomor WhatsApp yang diberi akses |
| Supervisor | Semua di atas + Nomor WhatsApp (kelola data), Pengaturan AI, Antrean & Risiko, Log Audit |
| Administrator | Semua, termasuk Tim & Akses serta penautan/pemutusan sesi WhatsApp |

Hak per nomor: `Tidak ada` · `Lihat saja` · `Balas chat` · `Kelola`.
Login ditahan 5 menit setelah 5 kali gagal.

## Pengujian

```bash
php artisan test            # Laravel
cd wa-gateway && npm test   # gateway Node (tanpa perlu Baileys terpasang)
```

| Berkas tes | Cakupan |
|---|---|
| `LoginTest` | Login, kunci 5× gagal, akun nonaktif, logout, log audit (TC01) |
| `KotakMasukTest` | Percakapan per hak akses, balas, ubah status (TC02, TC07) |
| `WebhookWhatsappTest` | Pesan masuk, duplikat, token, sesi |
| `KirimPesanKeluarTest` | Pengiriman, percobaan ulang, pusat risiko |
| `AntreanStatusTest` | Ubah status antrean: pesan terkirim tidak bisa diubah atau terkirim ulang, pesan ditahan tetap bisa disetujui |
| `NomorWhatsappSesiTest` | Penautan QR, kedaluwarsa, putus (TC11) |
| `BaileysGatewayTest` | Driver `baileys` (gateway dipalsukan), event QR, gateway mati |
| `AiClientTest` | Klien AI kompatibel OpenAI (penyedia dipalsukan), konfigurasi, perintah `ai:uji` |
| `ArtikelPengetahuanTest` | Basis pengetahuan: hak akses, CRUD, pengindeksan FTS5, skor dan ambang |
| `MesinJawabanTest` | Mesin jawaban: eskalasi, jawaban AI dengan sumber, mode aturan bawaan, nada marah |
| `PengaturanAiTest` | Pengaturan AI: uji kunci, keamanan alamat dan log, batas BR13, konsol Uji Keputusan |
| `AntiBanTest` | Jam kirim, batas per menit/jam/hari, pemanasan, guardrail, penjadwalan ulang (US12) |
| `DasborMetrikTest` | Perhitungan metrik harian, idempotensi, dasbor nyata, filter, akses per nomor (US13) |
| `LogAuditTest` | Log audit: filter, paginasi, ekspor, tak bisa diubah; Tim & Akses tercatat dan terlindungi (US14, US15) |
| `ArtikelDemoSeederTest` | Seeder artikel demo: aman diulang, sesuai batas form, pertanyaan umum menemukan artikel yang tepat |
| `LaporanTest` | Topik, hot keyword, pertanyaan teratas, demografi prospek, filter, akses, dan unduh PDF |
| `HalamanTest` | Semua halaman terbuka sesuai role |
| `SkemaSrsTest` | Tiap tabel dan kolom kamus data SRS ada, plus perilaku turunannya (PB-04) |
| `MigrasiSkemaSrsTest` | Peningkatan dari skema lama dengan data nyata tidak menghilangkan data |

## Struktur penting

```
app/Services/WhatsApp/   gateway (fake, baileys), sesi nomor, pesan masuk, QR
wa-gateway/              layanan Node.js + Baileys (proses terpisah)
app/Services/Pengiriman/ mesin anti-ban    app/Services/Metrik/  metrik harian
app/Jobs/                KirimPesanKeluar
app/Http/Controllers/    controller web; Api/ untuk webhook
routes/web.php           halaman    routes/api.php  webhook
```
