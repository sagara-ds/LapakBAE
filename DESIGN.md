# Desain LapakBae

Sumber visualnya adalah `LapakBAE.figcraft`. Beranda memakai tipografi editorial besar dengan kalimat “Jasa dekat. Usaha tumbuh.” Katalog dan halaman akun memakai label singkat, harga yang terlihat jelas, dan komponen yang bisa dipindai di HP.

| Token | Nilai | Penggunaan |
| --- | --- | --- |
| Kanvas | `#F7F6F2` | Latar utama |
| Teks | `#162B23` | Isi dan teks tombol utama |
| Hijau | `#2D6A4F` | Logo, splash, dan tindakan sekunder |
| Hijau tua | `#16392C` | Judul dan label |
| Sage muda | `#E5EFE7` | Pilihan aktif dan informasi pendukung |
| Terakota | `#E07A5F` | Tindakan utama dan salah satu bilah logo |

Inter dipakai untuk judul dan antarmuka sesuai desain. Kartu jasa menggunakan foto yang relevan jika tersedia. Kartu dan halaman detail menampilkan keadaan foto kosong bila jasa belum memiliki foto.

## Interaksi

- Saat beranda dibuka dari bagian atas, splash menyatukan tiga bilah logo dan dua bagian wordmark sebelum menampilkan tagline. Pengunjung bisa menutupnya lewat tombol Lewati atau Escape.
- GSAP dan ScrollTrigger menampilkan bagian halaman saat digulir. Lenis menghaluskan gulir dengan touch scroll bawaan tetap tersedia.
- Tombol formulir merespons saat ditekan. Teks proses dan bilah logo tampil selama permintaan server. Preferensi gerak terbatas tetap menampilkan status proses.
- Pemilih jadwal menunjukkan slot tersedia, tidak tersedia, dan dipilih dengan warna serta label. Status booking memiliki ikon, label, dan warna tersendiri.
- Katalog mengatur filter di sisi kiri pada desktop dan menyusunnya di atas hasil pada HP. Tabel operasional menumpuk informasi menjadi baris berlabel pada layar sempit.
