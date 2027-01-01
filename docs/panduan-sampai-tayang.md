# Panduan PickMe sampai tayang dan dapat komisi

Kerjakan dari atas ke bawah. Jangan lompat ke bagian hosting sebelum bagian 1 dan 2 selesai. Mengisi kolom produk dijelaskan di [panduan-mengisi.md](panduan-mengisi.md).

Tanda yang dipakai: **[kamu]** hanya bisa dilakukan olehmu di akunmu. **[belum dicek]** berarti saya belum melihat layarnya, jadi kirim tangkapan layar bila berbeda.

## 0. Pastikan jenis akun affiliate-mu (10 menit, lakukan dulu)

Dashboard yang kamu kirim beralamat `seller-affiliate.shopee.co.id`. Alamat itu disebut dipakai untuk **Program Afiliasi Penjual**. Menurut penjelasan pihak ketiga, program penjual berkaitan dengan produk dari toko sendiri. Yang dibutuhkan PickMe, yaitu mempromosikan produk toko mana pun, adalah **Shopee Affiliate Program** untuk kreator.

1. **[kamu]** Buka `https://affiliate.shopee.co.id` di Chrome dengan akun Google pribadi, masuk dengan akun Shopee-mu.
2. Kalau muncul dashboard berisi komisi dan pembuatan link untuk produk apa pun, kamu sudah terdaftar. Kalau muncul tombol daftar, berarti belum.
3. Kirim tangkapan layarnya (tutup angka, nomor rekening, dan data pribadi).

**Jadi, apakah kamu sudah jadi affiliator?** Kamu sudah punya akses ke sebuah dashboard affiliate, tetapi saya **belum bisa memastikan** itu program kreator. Langkah 0 menjawabnya. Angka nol itu wajar karena belum ada link yang diklik.

## 1. Siapkan isi di komputer (beberapa hari)

1. **Cadangkan** situs: LocalWP, klik kanan PickMe, **Export**.
2. **Pilih 10 produk.** Harga menengah, ada Komisi XTRA, toko Mall, Star+, Star, atau Supermarket, dan kamu bisa menjelaskan siapa yang cocok. Hitung di **PickMe, Kalkulator komisi**. Catat 20 calon, lalu ambil 10 terbaik.
3. **Isi produk** di **PickMe, Produk** sesuai panduan mengisi. Kalau datanya banyak, pakai **PickMe, Impor produk** (CSV). Hasil impor selalu draft. Kolom tautan boleh kosong dulu.
4. **10 artikel pertama** sedang disiapkan di pekerjaan terpisah, "Tulis 10 artikel pertama PickMe". Setelah draftnya jadi, kamu memeriksanya, menambahkan pengalaman yang benar-benar kamu alami, lalu menerbitkannya.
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

**Hasil yang diharapkan:** beranda, satu artikel, satu produk, dan menu Kategori terbuka di `ruanglulus.id/pickme/`, dan Ruang Lulus tetap seperti pembanding.

**Kalau rusak:** pulihkan cadangan dari langkah 1 lewat **Backups**. Folder `pickme` dan databasenya bisa dihapus terpisah tanpa menyentuh situs utama.

## 5. Setelah tayang

1. **Settings, Reading**: pastikan "Discourage search engines" **tidak** dicentang.
2. **PickMe, Tumbuhkan pengunjung, Mesin pencari**: kirim sitemap di Google Search Console (akun Google pribadi), tandai sudah dikirim, nyalakan **Pemberitahuan otomatis**. Jangan ubah `robots.txt` situs utama.
3. Pasang **Site Kit by Google** bila mau data Google di WordPress.
4. Isi tanggal tayang di **Kalender 90 hari**.

## 6. Daftarkan situs ke Shopee Affiliate, lalu buat link

Syarat program menyebut link hanya boleh ditaruh di media sosial dan situs yang **disetujui**. Jadi daftarkan situsnya **sebelum** memasang link.

1. **[kamu]** Di `affiliate.shopee.co.id`: bila belum terdaftar, klik daftar dan isi datamu, media sosial, dan alamat `https://ruanglulus.id/pickme/`. Nama pemilik rekening harus sama dengan nama pendaftar. Bila sudah terdaftar, cari menu akun atau media promosi untuk menambahkan situs. **[belum dicek]** letak menunya.
2. Tunggu jawaban. Tidak ada yang bisa menjamin diterima. Bila ditolak, kirim alasannya.
3. Setelah disetujui, ambil link tiap produk: salin alamat produk di Shopee, buka **Link Khusus (Custom Link)**, tempel, beri tag/Sub ID `pickme` bila kolomnya ada, lalu buat dan salin link. **[belum dicek]** nama kolomnya.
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

- Sudah dicoba di situs uji: semua alat PickMe 1.2.0.
- Dari sumber resmi: syarat [program Shopee Affiliate](https://help.shopee.co.id/portal/4/article/71217) (dibaca 1 Januari 2027) dan [pemasangan WordPress di Hostinger](https://docs.hostinger.com/wordpress/installing).
- Dari sumber pihak ketiga, bisa keliru: beda program [kreator dan penjual](https://digitalskola.com/blog/digital-marketing/perbedaan-shopee-affiliate-dan-shopee-affiliate-penjual), dan alamat [program penjual](https://www.tdmteam.com/post/langkah-daftar-shopee-affiliate-bagi-seller).
- Belum dicek: hosting-mu, letak menu di akun affiliate-mu, dan proses pindah situs di Hostinger.
