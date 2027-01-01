# Panduan PickMe sampai tayang dan dapat komisi

Kerjakan dari atas ke bawah. Jangan lompat ke bagian hosting sebelum bagian 1 dan 2 selesai. Mengisi kolom produk dijelaskan di [panduan-mengisi.md](panduan-mengisi.md).

Tanda yang dipakai: **[kamu]** hanya bisa dilakukan olehmu di akunmu. **[belum dicek]** berarti saya belum melihat layarnya, jadi kirim tangkapan layar bila berbeda.

## 0. Gabung Shopee Affiliate Program (15 menit, lakukan dulu)

PickMe mempromosikan produk toko mana pun, jadi yang dipakai adalah **Shopee Affiliate Program** (kreator). **Program Afiliasi Penjual** adalah program lain, untuk penjual. Halaman `affiliate.shopee.co.id` di akunmu masih menampilkan **Gabung Sekarang**, jadi akun yang sedang masuk tampaknya belum terdaftar di program kreator.

1. **Pilih satu akun Shopee dulu.** Akun yang kamu lihat di `affiliate.shopee.co.id` berbeda dengan akun di dashboard penjual. Pakai satu akun milikmu sendiri yang akan dipakai jangka panjang, dengan nomor HP terverifikasi. Jangan mendaftar program yang sama dengan beberapa akun.
2. **Siapkan rekening atas namamu sendiri** untuk pencairan. Nama pendaftar harus sama dengan nama pemilik rekening.
3. **[kamu]** Buka `https://affiliate.shopee.co.id`, cek nama akun di kanan atas, lalu klik **Gabung Sekarang**.
4. **[kamu]** Isi formulirnya dengan data asli. Bila diminta media sosial, isi akun yang benar-benar milikmu. Alamat situs ditambahkan setelah situs tayang (langkah 6).
5. **[kamu]** Baca syaratnya, lalu setujui sendiri. Kirim data pribadi hanya ke Shopee, jangan ke saya.
6. Tunggu hasil pemeriksaan. Tidak ada yang bisa menjamin diterima.

**Hasil yang diharapkan:** dashboard program kreator terbuka dan kamu bisa membuat link untuk produk toko lain. Kirim tangkapan layar menu kirinya (tutup angka, nama akun, dan rekening).

Angka "hingga 8% + Komisi XTRA" di halaman itu adalah promosi yang berlaku sekarang, bukan persentase tiap produk. Baca persentase asli per produk di dashboard. Komisi dasar juga tetap punya batas per pesanan.

## 1. Siapkan isi di komputer (beberapa hari)

1. **Cadangkan** situs: LocalWP, klik kanan PickMe, **Export**.
2. **Pilih 10 produk.** Harga menengah, ada Komisi XTRA, toko Mall, Star+, Star, atau Supermarket, dan kamu bisa menjelaskan siapa yang cocok. Hitung di **PickMe, Kalkulator komisi**. Catat 20 calon, lalu ambil 10 terbaik.
3. **Isi produk** di **PickMe, Produk** sesuai panduan mengisi. Kalau datanya banyak, pakai **PickMe, Impor produk** (CSV). Hasil impor selalu draft. Kolom tautan boleh kosong dulu.
4. **10 artikel pertama** sudah jadi. Ikuti [daftar artikel dan langkah mengimpornya](https://claude.ai/artifact/HE4YXjePvEbKKLzFXDiCiB) dengan file `artikel-pickme.xml`. Semuanya masuk sebagai draft. Tujuh bisa terbit setelah kamu baca (terbitkan bersamaan karena saling bertautan), dan tiga perlu tiga produk dulu. Tambahkan hanya pengalaman yang benar-benar kamu alami.
5. Lengkapi Tentang Kami, pengungkapan afiliasi, dan Kebijakan Privasi.
6. Hapus data contoh: **PickMe, Ringkasan, Hapus data contoh**.

**Hasil yang diharapkan:** 10 produk dan artikel milikmu sendiri tampil di `pickme.local`, tanpa tulisan "Contoh".

## 2. Pakai setiap alat PickMe sebelum hosting

| Alat | Yang kamu lakukan sekarang | Hasil yang diharapkan |
| --- | --- | --- |
| Ringkasan | Kerjakan yang ada di "Yang perlu dikerjakan" | Semua kotak bertanda beres, kecuali tautan yang memang menunggu |
| Produk | Lengkapi sampai **Kelengkapan produk** penuh | Hanya "Tautan toko" yang boleh belum |
| Kategori | Isi deskripsi kategori yang ada isinya | Tidak ada temuan deskripsi kosong |
| Tulis artikel SEO | Buka tiap artikel, ikuti panel **PickMe SEO**: kata kunci, judul, meta description, tautan antarartikel | Skor 80 ke atas bila wajar. Skor ini pedoman PickMe, bukan skor Google |
| Pemantau SEO | Klik **Periksa sekarang**, selesaikan "Kerjakan dulu" | Tidak ada temuan mendesak |
| Tumbuhkan pengunjung, Tautan antarartikel | Sambungkan artikel yang belum ditaut | Daftar kosong |
| Tumbuhkan pengunjung, Kalender 90 hari | Centang yang sudah. Tanggal tayang diisi di bagian 5 | Tugas berikutnya terlihat di Ringkasan |
| Tumbuhkan pengunjung, Bagikan | Lihat teksnya. Jangan kirim dulu | Kamu paham caranya |
| Tumbuhkan pengunjung, Mesin pencari dan Daftar email | Belum diapa-apakan | Baru berfungsi setelah tayang |
| Tautan dan harga | Perbarui harga yang lama | Tidak ada "Perlu dicek" |
| Pengaturan | Periksa kalimat pengungkapan dan batas komisi | Sesuai aturan terbaru |

## 3. Periksa hosting Hostinger (belum mengubah apa pun)

**Jangan** klik instal apa pun di bagian ini. Kirim tangkapan layar dari empat hal berikut, tutup kata sandi dan data pengguna Ruang Lulus. **[belum dicek]**

1. hPanel, **Websites**: nama paket dan daftar situs.
2. Dashboard situs ruanglulus.id: apakah ia WordPress atau aplikasi lain.
3. **Advanced, PHP Configuration** pada ruanglulus.id: versi PHP yang sedang dipakai.
4. **File Manager**, folder `public_html`: apakah sudah ada folder atau halaman bernama `pickme`.

**Yang menentukan:**

- PickMe butuh **PHP 8.3 atau lebih baru**. Situs di subfolder umumnya **berbagi versi PHP** dengan situs utama, dan pemasang Hostinger dapat menggantinya saat kamu klik Install. **Kalau ruanglulus.id memakai PHP di bawah 8.3, berhenti.** Menaikkannya bisa merusak Ruang Lulus. Kita pilih jalan lain bersama, misalnya subdomain dengan PHP sendiri bila paketmu mendukung.
- Kalau ruanglulus.id bukan situs PHP biasa, berhenti juga. Alamat `/pickme/` bisa bertabrakan dengan aplikasinya.

### Latihan di komputer (disarankan, belum saya coba)

Kamu punya salinan "Ruang-lulus" di LocalWP, jadi langkah subfolder bisa dilatih tanpa menyentuh hosting. Latihan ini hanya menguji cara pindah, bukan keadaan hosting.

1. Di LocalWP, klik kanan **Ruang-lulus**, **Clone site**. Latihan hanya di hasil clone. Jalankan, lalu klik **Site shell**.
2. Jalankan satu per satu (ganti `ALAMAT-CLONE` dan email-nya):

```bash
wp core download --path=pickme
wp config create --path=pickme --dbname=pickme_latihan --dbuser=root --dbpass=root
wp db create --path=pickme
wp core install --path=pickme --url=http://ALAMAT-CLONE.local/pickme --title=PickMe --admin_user=latihan --admin_email=email@contoh.id
```

3. Catat kata sandi yang ditampilkan, masuk ke `/pickme/wp-admin`, lalu ikuti langkah 7 sampai 10 di bawah dengan alamat clone.

**Hasil yang diharapkan:** clone Ruang Lulus normal dan PickMe terbuka di `/pickme/`. Kalau artikel di `/pickme/` menampilkan 404, ganti **Web Server** clone ke **Apache** di tab Overview, karena aturan nginx bawaan LocalWP bisa jadi tidak mengenali subfolder.

## 4. Pasang di ruanglulus.id/pickme/

Lakukan hanya setelah hasil bagian 3 sudah kita periksa.

1. **Cadangkan situs utama.** hPanel, **Files, Backups**: buat atau unduh cadangan file **dan** database. Simpan di komputermu. Jangan lanjut kalau unduhan belum ada.
2. Buka `ruanglulus.id`, coba masuk sebagai pengguna, catat halaman yang normal. Ini pembanding.
3. **Ganti kata sandi admin di LocalWP** menjadi panjang dan unik. Setelah dipindah, akun inilah yang dipakai di situs online. Jangan pakai `admin`.
4. Di hPanel, pasang WordPress baru: **Website, Auto Installer, WordPress**. Isi **Installation path** dengan `pickme` (jangan dikosongkan, kosong berarti menimpa alamat utama). Pilih **Create new database**. Bila muncul peringatan menimpa atau menghapus, **batalkan** dan kirim tangkapan layarnya.
5. Cek: `ruanglulus.id` masih normal, dan `ruanglulus.id/pickme/` menampilkan WordPress baru.
6. Aktifkan SSL bila belum (hPanel, **SSL**). Alamat harus `https`.
7. Di LocalWP, pasang plugin **All-in-One WP Migration**, pastikan data contoh sudah dihapus, lalu **Export to, File**.
8. Di `ruanglulus.id/pickme/wp-admin`, pasang plugin yang sama, **Import** file itu. Periksa alamat di browser mengandung `/pickme/` sebelum mengonfirmasi, karena impor menimpa isi WordPress tersebut. Kalau file terlalu besar untuk diunggah, berhenti dan kabari saya.
9. Masuk lagi dengan akun LocalWP-mu. Buka **Settings, Permalinks**, klik **Save Changes** dua kali.
10. Buka **Settings, General**: kedua alamat harus `https://ruanglulus.id/pickme`.
11. Pasang plugin verifikasi dua langkah untuk admin, lalu hapus plugin migrasi di situs online.

**Hasil yang diharapkan:** beranda, satu artikel, satu produk, dan menu Kategori terbuka di `ruanglulus.id/pickme/`, dan Ruang Lulus tetap seperti pembanding. Klik juga satu tautan di dalam artikel: alamatnya harus `ruanglulus.id/pickme/`, bukan `pickme.local`. Plugin migrasi biasanya menggantinya sendiri saat impor **[belum dicek]**. Kalau masih `pickme.local`, kabari saya.

**Kalau rusak:** pulihkan cadangan dari langkah 1 lewat **Backups**. Folder `pickme` dan databasenya bisa dihapus terpisah tanpa menyentuh situs utama.

## 5. Setelah tayang

1. **Settings, Reading**: pastikan "Discourage search engines" **tidak** dicentang.
2. **PickMe, Tumbuhkan pengunjung, Mesin pencari**: kirim sitemap di Google Search Console (akun Google pribadi), tandai sudah dikirim, nyalakan **Pemberitahuan otomatis**. Jangan ubah `robots.txt` situs utama.
3. Pasang **Site Kit by Google** bila mau data Google di WordPress.
4. Isi tanggal tayang di **Kalender 90 hari**.

## 6. Daftarkan situs ke Shopee Affiliate, lalu buat link

Syarat program menyebut link hanya boleh ditaruh di media sosial dan situs yang **disetujui**. Jadi daftarkan situsnya **sebelum** memasang link.

1. **[kamu]** Setelah diterima (langkah 0), cari di dashboard menu profil, akun, atau media promosi, lalu tambahkan `https://ruanglulus.id/pickme/`. **[belum dicek]** letaknya. Kalau tidak ada tempat menambahkan situs, tanyakan lewat **Pusat Bantuan** di kanan atas, dan jangan pasang link di situs sebelum dijawab.
2. Tunggu persetujuan bila diminta. Bila ditolak, kirim alasannya.
3. Ambil link tiap produk: salin alamat produk di Shopee, buka **Link Khusus (Custom Link)** di dashboard program kreator, tempel, beri Sub ID atau tag `pickme` bila ada kolomnya, lalu buat dan salin link. **[belum dicek]** nama kolomnya.
4. Tempel di **PickMe, Tautan dan harga** atau di halaman produk. Plugin menerima alamat `shopee.co.id` (termasuk `s.shopee.co.id`) dan `shope.ee`. Kalau link-mu ditolak, kirim **nama domainnya** saja kepada saya.

## 7. Membagikan link

1. Yang paling aman: bagikan **halaman PickMe** (PickMe, Tumbuhkan pengunjung, Bagikan). Pembaca membaca dulu, lalu menekan **Cek harga di toko**.
2. Link affiliate boleh dibagikan langsung hanya di media yang sudah terdaftar, selalu dengan penjelasan singkat dan tulisan bahwa itu link affiliate.
3. Facebook: halaman (fan page), bukan profil pribadi. WhatsApp: status atau orang yang memang bertanya, bukan pesan massal.
4. Dilarang: spam, teks yang sama berulang, iklan berbayar tanpa izin Shopee, menyamarkan link, memakai nama atau logo Shopee, membeli lewat link sendiri.

## 8. Cek klik pertama

1. Dari HP tanpa login ke WordPress, buka satu artikel dan tekan **Cek harga di toko**. Jangan membeli.
2. **PickMe, Ringkasan**: "Klik 7 hari" bertambah satu.
3. Dashboard Shopee: **Laporan Klik** biasanya baru terisi setelah pembaruan harian (di dashboard-mu tertulis pukul 15.30 WIB).
4. Satu kali uji cukup. Jangan menekan link sendiri berulang-ulang.

Komisi baru muncul bila **orang lain** membeli, lalu melewati validasi. Tidak ada jaminan jumlahnya.

## Yang sudah dan belum dipastikan

- Sudah dicoba di situs uji: semua alat PickMe 1.2.0, dan perbaikan kecil di 1.2.1.
- Dari sumber resmi: syarat [program Shopee Affiliate](https://help.shopee.co.id/portal/4/article/71217) (dibaca 1 Januari 2027) dan [pemasangan WordPress di Hostinger](https://docs.hostinger.com/wordpress/installing).
- Dari sumber pihak ketiga, bisa keliru: beda program [kreator dan penjual](https://digitalskola.com/blog/digital-marketing/perbedaan-shopee-affiliate-dan-shopee-affiliate-penjual), dan alamat [program penjual](https://www.tdmteam.com/post/langkah-daftar-shopee-affiliate-bagi-seller).
- Belum dicek: hosting-mu, letak menu di akun affiliate-mu, dan proses pindah situs di Hostinger.
