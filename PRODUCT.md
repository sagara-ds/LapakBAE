# LapakBae

LapakBae menghubungkan pelanggan dan penyedia jasa UMKM di Purwokerto.

## Alur pelanggan

1. Cari dan bandingkan jasa sebagai pengunjung. Filter berdasarkan kategori dan area, lalu urutkan sesuai kebutuhan.
2. Pilih tanggal serta jam mulai berdasarkan jadwal WIB, durasi jasa, tanggal libur, dan benturan yang tercatat.
3. Masuk ke akun pembeli. Pilihan jadwal ikut dibawa ke formulir pemesanan.
4. Isi kontak dan alamat, tinjau biaya, lalu kirim pesanan.
5. Pantau keputusan penyedia dan perjalanan pesanan. Pembeli dapat membatalkan sebelum pekerjaan dimulai.
6. Bayar tunai langsung kepada penyedia setelah pekerjaan selesai dan kirim satu ulasan.

## Peran

- **Pembeli** melihat pesanan sendiri, mengubah profil, membatalkan sesuai status, dan mengirim ulasan untuk pekerjaan selesai.
- **Pemilik usaha** mengelola profil usaha, jasa, jadwal mingguan, tanggal libur, dan pesanan untuk usahanya. Ia dapat mengonfirmasi atau menolak permintaan lalu mencatat pengerjaan dan penyelesaian.
- **Admin** melihat data lintas usaha, memverifikasi toko, mengelola akun, kategori, jasa, dan moderasi ulasan, serta melihat statistik pemesanan.

## Implementasi

PHP Native menangani routing, sesi, validasi, dan akses per peran. SQLite menyimpan tarif pada saat pesanan dibuat beserta tanggal, alamat, dan catatan perubahan status. Ulasan yang dapat ditampilkan dipakai pada detail jasa dan bagian pengalaman pelanggan di beranda.
