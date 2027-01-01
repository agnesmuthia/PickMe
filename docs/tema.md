# Memasang tema PickMe di LocalWP

**Tujuan.** Menampilkan desain PickMe di `pickme.local`. Kebutuhan: WordPress 7.0 ke atas dan PHP 8.2 ke atas, jadi tema ini bisa dipasang sebelum PHP dinaikkan. Plugin Pickme Core butuh PHP 8.3 ke atas.

## Memasang

Kalau tema versi lama sudah terpasang, langkahnya sama. WordPress akan bertanya, lalu klik **Replace active with uploaded**.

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
| Homepage | Foto seseorang di sofa dengan kotak cari besar di sebelah kiri |
| Kotak "Cari yang cocok untukmu" (setelah plugin aktif) | Pilih kategori, anggaran, dan kebutuhan, lalu muncul paling banyak 3 produk beserta alasannya |
| `pickme.local/perbandingan/` | Judul "Bandingkan produk sebelum memilih" |
| Ikon kaca pembesar | Kotak cari terbuka |
| Jendela browser disempitkan | Menu berubah menjadi tombol, tidak ada yang terpotong |

Produk, kategori, harga, dan tabel perbandingan baru muncul setelah plugin Pickme Core aktif dan terisi. Sampai saat itu bagian tersebut disembunyikan dari pengunjung. Saat kamu login, kotak petunjuk menjelaskan apa yang perlu diisi.

## Mengganti foto homepage

Buka **Appearance, Editor, Templates, Front Page**, klik bagian hero, lalu isi **ID foto pengganti** di panel kanan. ID foto terlihat di alamat browser saat kamu membuka foto itu di **Media** (angka setelah `post=` atau `item=`). Foto bawaan dibuat dengan AI, jadi orang di dalamnya bukan orang sungguhan.

## Kembali ke tampilan lama

Buka **Appearance, Themes**, lalu aktifkan tema lain. Halaman dan artikel tidak terhapus.

## Untuk pengembang

- Semua data produk masuk lewat `inc/data.php`, sesuai [data.md](data.md).
- Blok tema memakai awalan `pickme-theme/` dan dirender dari folder `blocks/`.
- Tema tidak memuat JavaScript sendiri. Interaksi memakai `:has()` dan elemen formulir.
- Huruf Plus Jakarta Sans disertakan di dalam tema (lisensi OFL).

## Kategori

Menu **Kategori** membuka daftar semua kategori yang aktif. Di HP daftarnya tampil di dalam menu. Kategori tanpa produk dan artikel terbit ditandai "Segera hadir", dan tanda itu hilang sendiri setelah ada isi pertama. Menyembunyikan kategori: **PickMe, Kategori**, lalu klik **Nonaktifkan**.
