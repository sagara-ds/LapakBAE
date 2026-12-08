# LapakBae

Marketplace jasa UMKM di Purwokerto. Pengunjung bisa mencari jasa dan melihat jadwal. Pembeli masuk sebelum memesan. Penyedia meninjau pesanan, mengerjakannya, lalu menandainya selesai. Pelanggan membayar tunai langsung ke penyedia dan dapat memberi satu ulasan per pesanan yang selesai.

## Menjalankan di localhost

Siapkan PHP 8.1+ dengan ekstensi `PDO_SQLite`, `mbstring`, dan `fileinfo`. Jalankan dari akar repo.

```sh
php bin/lapakbae.php init
php -S 127.0.0.1:8090 -t public public/router.php
```

Buka [LapakBae](http://127.0.0.1:8090/). Gunakan `public/` sebagai document root agar kode PHP aplikasi, database, dan berkas unggahan tersimpan di luar jalur publik. SQLite membuat `storage/lapakbae.sqlite` secara otomatis. Variabel `LAPAKBAE_DATABASE` dapat menunjuk ke lokasi database lain.

## Katalog dan akun lokal

Perintah opsional di bawah mengisi katalog lokal dengan layanan contoh. Masukkan kata sandi lokal lewat variabel lingkungan, lalu jalankan penyiapan. Contoh PowerShell.

```powershell
$env:LAPAKBAE_SEED_PASSWORD = Read-Host 'Kata sandi akun lokal' -MaskInput
php bin/lapakbae.php seed-local
Remove-Item Env:LAPAKBAE_SEED_PASSWORD
```

Akun lokal memakai email `pembeli@lapakbae.test`, `resik@lapakbae.test`, dan `admin@lapakbae.test`. Gunakan kata sandi yang kamu masukkan saat seed pertama. Pelanggan dan pemilik usaha juga bisa membuka akun sendiri lewat halaman daftar. Admin untuk database tanpa data lokal bisa dibuat dengan `php bin/lapakbae.php admin EMAIL` setelah mengatur `LAPAKBAE_ADMIN_PASSWORD`.

## Alur aplikasi

- Katalog menyimpan kata kunci, kategori, area, urutan, dan halaman di URL.
- Jadwal berdasarkan WIB, jam operasional, tanggal libur, durasi jasa, dan pesanan aktif. SQLite memeriksa benturan dalam transaksi saat menerima pesanan.
- Sesi dan CSRF melindungi formulir. Server memeriksa peran dan kepemilikan pesanan. Harga, durasi, dan penyedia diverifikasi dari data aplikasi.
- Status tersimpan sebagai menunggu konfirmasi, dikonfirmasi, ditolak, sedang dikerjakan, selesai, atau dibatalkan. Timeline menampilkan riwayat perubahan yang tercatat.
- Desain berasal dari `LapakBAE.figcraft`. GSAP, ScrollTrigger, dan Lenis digunakan untuk intro logo, navigasi gulir, dan transisi. Tombol formulir menampilkan indikator selama permintaan server berlangsung.

## Pemeriksaan

```sh
npm test
node tests/http_flow.mjs
```

Pengujian HTTP memakai server loopback dan database SQLite sementara. Node.js 22+ diperlukan untuk pengujian tersebut.
