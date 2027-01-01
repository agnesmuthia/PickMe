# Memasang dan memperbarui Pickme Core di LocalWP

## Memperbarui ke versi 1.2.0

Berlaku dari versi 1.0.0 maupun 1.1.0.

Produk, tautan, klik, dan artikelmu tetap ada. Jangan hapus plugin lama.

1. Di LocalWP, klik kanan situs PickMe, pilih **Export**. Ini cadanganmu.
2. Buka **Plugins, Add Plugin, Upload Plugin**, pilih `pickme-core-1.2.0.zip`, lalu klik **Install Now**.
3. WordPress memberi tahu bahwa plugin sudah terpasang. Klik **Replace current with uploaded**.
4. Buka **Appearance, Themes, Add Theme, Upload Theme**, pilih `pickme-tema-2.1.0.zip`, lalu klik **Install Now** dan **Replace active with uploaded** (atau **Replace current with uploaded**). Lewati langkah ini bila tema 2.1.0 sudah terpasang.
5. Buka `pickme.local` dan muat ulang halamannya.

Hasil yang diharapkan: **Plugins** menampilkan Pickme Core versi 1.2.0, menu PickMe berisi **Tulis artikel SEO**, **Pemantau SEO**, dan **Tumbuhkan pengunjung**, dan halaman Kategori menampilkan dua belas kategori. Kalau ada yang tidak sesuai, pasang lagi zip versi lama dengan cara yang sama.

Semua kategori dinyalakan sekali saja saat pembaruan dari 1.0.0. Untuk menyembunyikan satu kategori, buka **PickMe, Kategori**, pilih kategorinya, lalu matikan. Pilihanmu tidak diubah lagi.

### Tulis artikel SEO

1. Buka **PickMe, Tulis artikel SEO**, isi kata kunci, pilih jenis artikel dan produknya, lalu klik **Buat draft artikel**.
2. Isi bagian yang berisi petunjuk abu-abu. Petunjuk yang tidak diisi tidak ikut terbit.
3. Panel **PickMe SEO** di kanan menilai tulisanmu sambil kamu mengetik dan menyebutkan yang perlu diperbaiki. Untuk artikel lama, buka artikelnya lalu klik ikon bintang di kanan atas.

Alat ini tidak menulis isi artikel. Penulisan dengan AI memerlukan kunci API berbayar dan belum dipasang. Skornya adalah pedoman PickMe, bukan skor Google.

### Pemantau SEO

Buka **PickMe, Pemantau SEO**. Sakelar **Pantau setiap hari** menyalakan dan mematikannya. Klik **Periksa sekarang** untuk hasil langsung. Di LocalWP, pemeriksaan harian hanya berjalan saat situs menyala dan dibuka. Tautan afiliasi tidak pernah dibuka otomatis supaya tidak tercatat sebagai klikmu sendiri.

Data Google Search Console dan Analytics baru bisa dihubungkan setelah situs tayang.

### Tumbuhkan pengunjung

1. **Kalender 90 hari.** Mulai dari sini. Klik **Siapkan artikel** untuk membuka alat tulis dengan kata kunci yang sudah terisi, lalu centang tugas yang selesai. Isi tanggal tayang setelah situs tayang.
2. **Bagikan.** Pilih artikel atau produk, salin teksnya, lalu kirim sendiri. Batas dari aturan Shopee tertulis di halaman itu.
3. **Asal pengunjung.** Terisi sendiri setelah ada pengunjung. Kunjunganmu saat login tidak dihitung.
4. **Tautan antarartikel.** Daftar artikel yang belum ditaut dari artikel lain.
5. **Mesin pencari.** Setelah tayang, kirim sitemap ke Google sekali, lalu nyalakan **Pemberitahuan otomatis** untuk Bing.
6. **Daftar email.** Hubungkan formulir dari layanan email. Sebelum itu formulirnya tidak tampil.

Untuk menguji pencatatan, buka sebuah artikel di jendela penyamaran dengan tambahan `?utm_source=whatsapp` di alamatnya. Baris WhatsApp di **Asal pengunjung** bertambah satu.

---

# Pemasangan pertama

**Tujuan.** Menambahkan data produk, tautan afiliasi, pencatatan klik, kalkulator komisi, dan pencari produk ke `pickme.local`.

**Kebutuhan.** WordPress 7.0 ke atas dan PHP 8.3 ke atas. Situsmu masih memakai PHP 8.2, jadi PHP dinaikkan lebih dulu. Semua langkah ini hanya mengubah situs di komputermu, bukan ruanglulus.id.

## 1. Cadangkan situs

Di LocalWP, klik kanan nama situs PickMe, pilih **Export**, lalu simpan file zip-nya.

## 2. Naikkan PHP

1. Buka situs PickMe di LocalWP, tab **Overview**.
2. Pada **PHP Version**, pilih versi 8.5. Kalau tidak ada, pilih 8.4 atau 8.3.
3. Klik **Apply**, tunggu unduhan selesai, lalu klik **Start site** bila situs belum berjalan.

Hasil yang diharapkan: `pickme.local` terbuka seperti biasa. Kalau tidak, pilih lagi 8.2.29 dan kirimkan pesan kesalahannya.

## 3. Pasang plugin

1. Klik **WP Admin** di LocalWP.
2. Buka **Plugins, Add Plugin, Upload Plugin**.
3. Pilih `pickme-core-1.2.0.zip`, klik **Install Now**, lalu **Activate**. Jangan ekstrak zip-nya.

Hasil yang diharapkan: menu **PickMe** muncul di kiri atas dashboard. Kategori dan daftar kebutuhan sudah terisi.

Kalau tema PickMe versi lama masih terpasang, pasang juga zip tema yang baru. Caranya ada di [tema.md](tema.md).

## 4. Lihat dengan data contoh

Buka **PickMe, Ringkasan**, lalu klik **Pasang data contoh**. Enam produk dan tiga artikel contoh muncul di situs. Semuanya bertanda contoh, tanpa harga, dan tidak masuk Google. Klik **Hapus data contoh** sebelum situs tayang.

## 5. Tambah produk pertamamu

1. Klik **Tambah produk**, isi nama produk.
2. **Tautan, harga, dan komisi.** Salin tautan dan persentase dari dashboard affiliate. Perkiraan komisi langsung terlihat.
3. **Penilaianmu.** Isi siapa yang cocok dan siapa yang sebaiknya melewati produk ini.
4. **Kebutuhan pembaca.** Pilih yang benar saja. Ini dipakai oleh "Cari yang cocok untukmu".
5. **Spesifikasi dan sumber.** Tulis nilai beserta tautan sumbernya.
6. Di kanan, pilih kategori dan foto, lalu klik **Publish**. Kotak **Kelengkapan produk** menunjukkan yang masih kurang.

Untuk memuat produk di artikel, buka **Posts, Add New**, klik tombol **+**, lalu cari blok **Kotak produk**, **Tabel perbandingan**, atau **Pengungkapan afiliasi**.

## Menguji

| Lakukan | Hasil yang diharapkan |
| --- | --- |
| Buka halaman produk di jendela penyamaran, klik **Cek harga di toko** | Halaman toko terbuka, dan **Klik 7 hari** di Ringkasan bertambah satu. Klikmu saat login tidak dihitung |
| **PickMe, Tautan dan harga**, ubah satu harga, simpan | Harga di situs berubah dan bertanggal hari ini |
| **PickMe, Kalkulator komisi**, isi 8.000.000 dan komisi dasar 2 | Komisi dasar Rp10.000, terkena batas |
| **PickMe, Impor produk**, unduh contoh, isi satu baris, unggah | Produk baru masuk sebagai draft |
| Homepage, isi "Cari yang cocok untukmu" | Paling banyak tiga produk beserta alasannya |

## Pekerjaan rutin

Harga dianggap lama setelah 14 hari dan tidak lagi ditampilkan ke pembaca. Seminggu sekali, buka **PickMe, Ringkasan**, lalu klik **Perbarui sekaligus** pada kotak **Cek ulang harga**.

## Membatalkan

Buka **Plugins**, lalu klik **Deactivate** pada Pickme Core. Data tidak terhapus. Data hanya ikut terhapus bila pilihan penghapusan di **PickMe, Pengaturan** dicentang lalu plugin dihapus.

## Untuk pengembang

Uji otomatis, hanya di situs lokal (di LocalWP, klik **Site shell** lebih dulu):

```bash
wp eval-file wp-content/plugins/pickme-core/tests/run.php
```
