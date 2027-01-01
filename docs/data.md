# Kesepakatan data plugin dan theme

Theme hanya membaca data lewat fungsi di bawah. Semua fungsi dicek dulu dengan `function_exists()`.

## Jenis konten

| Nama | Alamat | Keterangan |
| --- | --- | --- |
| `pickme_product` | `/produk/` | Produk. Judul, isi, kutipan, gambar utama |
| `pickme_category` | `/kategori/` | Bertingkat, untuk produk dan artikel |
| `pickme_brand` | `/merek/` | Untuk produk |
| `pickme_need` | tidak ada | Kebutuhan pembaca, untuk produk. Dipakai pencari produk |
| `pickme_format` | `/format/` | Untuk artikel: `rekomendasi`, `perbandingan`, `panduan`, `anggaran`, `solusi` |

Term meta kategori: `pickme_active` (`'1'`/`'0'`, tanpa nilai berarti aktif), `pickme_order`, `pickme_image_id`.

## Fungsi

- `pickme_core_get_product( int $id ): ?array` dengan kunci `id`, `name`, `url`, `image_id`, `brand`, `category`, `summary`, `pick_if`, `skip_if`, `audience` (teks), `pros`, `cons` (daftar teks), `needs` (daftar nama), `facts` (daftar `label`, `value`, `source_url`, `checked_at`, `status`: `verified|review|missing|outdated`), `alternatives` (daftar ID), `offer`, `is_sample`.
- `offer` berisi `null` atau `id`, `price` (int atau null), `checked_at` (`Y-m-d` atau null), `is_stale`, `url`, `store_name`, `store_type`.
- `pickme_core_get_categories( bool $top_only = true ): WP_Term[]` hanya kategori aktif, sudah berurutan.
- `pickme_core_get_category_tree(): array` kategori utama aktif dengan kunci `term`, `children` (WP_Term[] yang aktif), `products`, `posts` (jumlah terbit), dan `is_empty`.
- `pickme_core_get_featured_products( int $limit ): int[]` pilihan editor.
- `pickme_core_get_popular_products( int $limit ): int[]` dan `pickme_core_get_popular_posts( int $limit ): int[]` menurut klik 30 hari terakhir. Kosong bila belum ada data.
- `pickme_core_get_product_posts( int $product_id, int $limit = 6 ): int[]` artikel yang memuat produk.
- `pickme_core_get_compare_ids(): int[]` produk dari alamat `?produk=slug-a,slug-b`, paling banyak 4.
- `pickme_core_get_needs( int $category_id = 0 ): WP_Term[]` kebutuhan yang punya produk terbit, bisa dibatasi ke satu kategori.
- `pickme_core_get_budgets(): array` daftar `max` dan `label`. `max` 0 berarti tidak dibatasi.
- `pickme_core_get_finder_request(): array` membaca `?pm_kategori=slug&pm_butuh[]=slug&pm_anggaran=300000` menjadi `category`, `needs`, `budget`, `submitted`.
- `pickme_core_find_products( array $request, int $limit = 3 ): array` daftar `id`, `matches`, `misses`, `in_budget`. Nilai `in_budget` `null` berarti harga belum ada atau sudah lama. Produk di atas anggaran tidak ikut. Urutannya: kebutuhan terpenuhi, harga diketahui, Pilihan Editor, terbaru. Besaran komisi tidak dipakai.
- `pickme_core_get_disclosure(): string` kalimat pengungkapan afiliasi.

## Tombol produk

Tautan langsung ke `offer['url']`, tanpa pengalihan, dengan `rel="sponsored nofollow noopener"` dan atribut `data-pickme-offer`, `data-pickme-post`, `data-pickme-placement`. Skrip plugin mencatat kliknya.

## Blok di plugin

| Blok | Kelas CSS |
| --- | --- |
| `pickme/product` | `.pickme-product`, `__media`, `__body`, `__name`, `__summary`, `__verdict`, `__price`, `__checked`, `__button` |
| `pickme/compare` | `.pickme-compare`, `__table`, `__cards`, `__card`, `__label`, `__value`, `__unverified` |
| `pickme/disclosure` | `.pickme-disclosure` |

Warna diambil dari variabel CSS theme. Plugin hanya memberi tata letak dasar.

## Kunjungan per saluran

Tabel `pickme_visits_daily` berisi `day`, `source`, `post_id`, `visits`, dan `clicks`. Nilai `source` ada di `src/Growth/Channel.php`. Blok `pickme-theme/newsletter` menerima `action` dan `kolom` dari **Tumbuhkan pengunjung, Daftar email** bila atributnya kosong.
