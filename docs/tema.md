# Memasang tema PickMe di LocalWP

**Tujuan.** Menampilkan desain PickMe di `pickme.local`. Kebutuhan: WordPress 7.0 ke atas dan PHP 8.2 ke atas, jadi tema ini bisa dipasang sebelum PHP dinaikkan.

## Memasang

1. Di LocalWP, klik **Start site**, lalu **WP Admin**.
2. Buka **Appearance, Themes, Add Theme, Upload Theme**.
3. Pilih `pickme-tema.zip`, klik **Install Now**, lalu **Activate**. Jangan ekstrak zip-nya.
4. Di bagian atas dashboard muncul kotak PickMe. Klik **Siapkan halaman PickMe**. Tombol ini membuat halaman Beranda, Kategori, Perbandingan, Blog, dan Tentang Kami bila belum ada, menjadikan Beranda sebagai halaman depan, mengatur alamat artikel, dan memasang Bahasa Indonesia untuk situs. Bahasa dashboard tetap.
5. Bila kotak hijau menyebut Bahasa Indonesia belum terpasang, buka **Settings, General, Site Language**, pilih **Bahasa Indonesia**, lalu simpan.
6. Buka **Users, Profile**, isi **Nickname** dengan nama penulis, pilih di **Display name publicly as**, lalu simpan. Nama ini tampil di artikel.

## Menguji

| Buka | Hasil yang diharapkan |
| --- | --- |
| `pickme.local` | Header, logo, dan judul "Temukan Produk yang Tepat Sebelum Membeli." |
| Pilihan "Air fryer untuk keluarga kecil" di homepage | Gambar di dalam huruf P berganti |
| `pickme.local/perbandingan/` | Judul "Bandingkan produk sebelum memilih" |
| Ikon kaca pembesar | Kotak cari terbuka |
| Jendela browser disempitkan | Menu berubah menjadi tombol, tidak ada yang terpotong |

Produk, kategori, harga, dan tabel perbandingan baru muncul setelah plugin Pickme Core aktif dan terisi. Sampai saat itu bagian tersebut disembunyikan dari pengunjung. Saat kamu login, kotak petunjuk menjelaskan apa yang perlu diisi.

## Kembali ke tampilan lama

Buka **Appearance, Themes**, lalu aktifkan tema lain. Halaman dan artikel tidak terhapus.

## Untuk pengembang

- Semua data produk masuk lewat `inc/data.php`, sesuai [data.md](data.md).
- Blok tema memakai awalan `pickme-theme/` dan dirender dari folder `blocks/`.
- Tema tidak memuat JavaScript sendiri. Interaksi memakai `:has()` dan elemen formulir.
- Huruf Plus Jakarta Sans disertakan di dalam tema (lisensi OFL).
