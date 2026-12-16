# Checklist Uji Sebelum Presentasi

Centang `[x]` kalau lolos. Yang ditandai ✅ sudah saya uji lewat HTTP; yang kosong butuh mata atau WhatsApp.

## A. Layanan
- [x] ✅ Laravel :8000, queue worker, dan Vite hidup (`composer dev`)
- [ ] Gateway WhatsApp :3001 hidup (`cd wa-gateway && npm start`), nomor "Rifqi" Tersambung
- [x] ✅ Log Laravel bersih saat semua halaman dibuka (0 error)
- [x] ✅ Tes otomatis: 263 lulus

## B. Login dan hak akses (hasil uji HTTP)
- [x] ✅ Admin: login berhasil, 13 halaman terbuka tanpa error
- [x] ✅ Supervisor: semua terbuka kecuali Tim dan Akses (dialihkan, sesuai aturan)
- [x] ✅ Agen (Dewi): hanya Dasbor, Kotak Masuk, Kontak, Prospek, Basis Pengetahuan. Halaman admin dialihkan.
- [x] ✅ Akun nonaktif ditolak (kembali ke login)

## C. Tampilan (perlu dilihat di browser)
- [ ] Login: tidak ada layout rusak, tombol Masuk bekerja
- [ ] Kotak Masuk: daftar percakapan, gelembung chat, panel kanan (tahap/skor/keputusan AI)
- [ ] Basis Pengetahuan: ±30 artikel, bisa dibuka dan difilter
- [ ] Kontak: tabel, pencarian, filter, ekspor CSV
- [ ] Prospek: daftar, rincian skor, form tindak lanjut (catatan wajib)
- [ ] Pengaturan AI: kata kunci, jeda, nomor uji
- [ ] Nomor WhatsApp: status sesi dan Mode AI
- [ ] Tim dan Akses, Pusat Risiko, Riwayat Antrean terbuka
- [ ] Dasbor dan Log Audit: data contoh (jangan disebut data nyata)
- [ ] Konsol browser (F12) tanpa error merah

## D. Chat WhatsApp sungguhan (dari HP kedua)
Kirim urut, tunggu 3–8 detik tiap balasan.

| # | Kirim | Harapan | Lolos |
|---|---|---|---|
| 1 | `Halo, nama anak saya Nova, kelas 8 SMP, mau les matematika, berapa biayanya?` | Dijawab biaya Rp450.000; kontak dan prospek baru muncul | [ ] |
| 2 | `Bisa trial dulu?` | Dijawab: kelas percobaan gratis | [ ] |
| 3 | `Cara daftarnya gimana?` | Dijawab: lima langkah pendaftaran | [ ] |
| 4 | `Ada les bahasa Mandarin?` | Dieskalasi: "Pertanyaan Anda kami teruskan ke admin." | [ ] |
| 5 | `Mau bicara dengan admin` | Dieskalasi seketika | [ ] |

- [ ] Halaman Kotak Masuk ikut terbarui sendiri (tanpa refresh) dan scroll ke pesan terbaru
- [ ] Panel kanan menampilkan sumber artikel dan keyakinan untuk pesan #1
- [ ] Pesan #4 dan #5 berlabel "Eskalasi AI"

## E. Cadangan kalau gagal
- [ ] Rekaman layar satu demo yang berhasil sudah disimpan
- [ ] Tahu cara pindah ke `WHATSAPP_DRIVER=fake` dan `AI_DRIVER=fake` di `.env`, lalu restart `composer dev`
