<?php
declare(strict_types=1);

namespace PickMe\Core\Sample;

use PickMe\Core\Product\Details;
use PickMe\Core\Product\Offers;
use PickMe\Core\Product\Types;

use const PickMe\Core\DIR;

defined( 'ABSPATH' ) || exit;

/**
 * Data contoh untuk melihat tampilan situs di komputer sendiri.
 * Semua nama fiktif, bertanda contoh, tanpa harga, dan tidak diindeks Google.
 */
final class Sample {
	public static function is_available(): bool {
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		return 'production' !== wp_get_environment_type() || 'localhost' === $host || str_ends_with( $host, '.local' ) || array() !== self::ids();
	}

	/** @return list<int> */
	public static function ids(): array {
		return get_posts( array( 'post_type' => array( Types::PRODUCT, 'post', 'attachment' ), 'post_status' => array( 'inherit', 'publish', 'draft', 'pending', 'private', 'future', 'trash' ), 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_pickme_sample', 'meta_value' => '1' ) );
	}

	public static function add(): int {
		if ( self::ids() ) {
			return 0;
		}
		$ids    = array();
		$photos = array();
		foreach ( self::products() as $key => $item ) {
			$id = wp_insert_post( array( 'post_type' => Types::PRODUCT, 'post_status' => 'publish', 'post_title' => $item['name'], 'post_excerpt' => $item['summary'] ) );
			if ( ! $id || is_wp_error( $id ) ) {
				continue;
			}
			$ids[ $key ] = $id;
			Details::save( $id, $item + array( 'sample' => true ) );
			$parent = term_exists( $item['category'][0], Types::CATEGORY, 0 );
			$child  = $parent ? term_exists( $item['category'][1], Types::CATEGORY, (int) $parent['term_id'] ) : null;
			if ( $child ) {
				wp_set_object_terms( $id, array( (int) $child['term_id'] ), Types::CATEGORY );
			}
			$photo = $item['photo'] ?? '';
			if ( '' !== $photo ) {
				$photos[ $photo ] ??= self::photo( $photo );
				set_post_thumbnail( $id, $photos[ $photo ] );
			}
			$needs = array_map( static fn ( string $name ): int => Types::ensure_term( $name, 0, Types::NEED ), $item['needs'] );
			wp_set_object_terms( $id, $needs, Types::NEED );
			$offer = Offers::save( $id, array( 'store_name' => 'Toko Contoh', 'url' => 'https://shopee.co.id/', 'source_url' => '' ) );
			Offers::set_primary( $id, $offer );
		}
		if ( isset( $ids['fryer_a'], $ids['fryer_b'] ) ) {
			Details::save( $ids['fryer_a'], array( 'alternatives' => array( $ids['fryer_b'] ) ) );
			Details::save( $ids['fryer_b'], array( 'alternatives' => array( $ids['fryer_a'] ) ) );
		}
		$total = count( $ids ) + count( array_filter( $photos ) );
		foreach ( self::posts( $ids ) as $post ) {
			$id = wp_insert_post( wp_slash( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $post['title'], 'post_excerpt' => $post['excerpt'], 'post_content' => $post['content'] ) ) );
			if ( ! $id || is_wp_error( $id ) ) {
				continue;
			}
			++$total;
			update_post_meta( $id, '_pickme_sample', '1' );
			wp_set_object_terms( $id, $post['format'], Types::FORMAT );
			$term = term_exists( $post['category'], Types::CATEGORY, 0 );
			if ( $term ) {
				wp_set_object_terms( $id, array( (int) $term['term_id'] ), Types::CATEGORY );
			}
		}
		return $total;
	}

	/** Foto contoh buatan AI, tanpa merek. */
	private static function photo( string $name ): int {
		$file = wp_upload_bits( "contoh-$name.jpg", null, (string) file_get_contents( DIR . "/assets/contoh/$name.jpg" ) );
		if ( $file['error'] ) {
			return 0;
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$id = wp_insert_attachment( array( 'post_title' => 'Foto contoh', 'post_mime_type' => 'image/jpeg' ), $file['file'] );
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file['file'] ) );
		update_post_meta( $id, '_wp_attachment_image_alt', 'Foto contoh produk' );
		update_post_meta( $id, '_pickme_sample', '1' );
		return $id;
	}

	public static function remove(): int {
		$ids = self::ids();
		foreach ( $ids as $id ) {
			wp_delete_post( $id, true );
		}
		return count( $ids );
	}

	/** @return array<string, array<string, mixed>> */
	private static function products(): array {
		$fact = static fn ( string $label, string $value = '' ): array => array( 'label' => $label, 'value' => $value );
		return array(
			'fryer_a'  => array(
				'name'     => 'Contoh Air Fryer Ringkas 3 Liter',
				'photo'    => 'airfryer',
				'category' => array( 'Kitchen & Dining', 'Air Fryer' ),
				'summary'  => 'Air fryer kecil untuk dapur sempit dan porsi satu sampai dua orang.',
				'pick_if'  => 'kamu memasak untuk satu atau dua orang.',
				'skip_if'  => 'kamu sering memasak untuk banyak orang sekaligus.',
				'audience' => 'Penghuni kos dan pasangan muda',
				'needs'    => array( 'Hemat tempat', 'Untuk 1 sampai 2 orang', 'Mudah dibersihkan' ),
				'pros'     => array( 'Tidak memakan tempat', 'Keranjang mudah dilepas' ),
				'cons'     => array( 'Porsi besar perlu dua kali masak' ),
				'facts'    => array( $fact( 'Kapasitas', '3 liter' ), $fact( 'Daya' ), $fact( 'Garansi' ) ),
				'featured' => true,
			),
			'fryer_b'  => array(
				'name'     => 'Contoh Air Fryer Keluarga 6 Liter',
				'photo'    => 'airfryer',
				'category' => array( 'Kitchen & Dining', 'Air Fryer' ),
				'summary'  => 'Kapasitas lebih besar untuk menu keluarga dalam satu kali masak.',
				'pick_if'  => 'kamu memasak untuk tiga sampai lima orang.',
				'skip_if'  => 'meja dapurmu sempit.',
				'audience' => 'Keluarga kecil',
				'needs'    => array( 'Untuk keluarga', 'Dipakai setiap hari' ),
				'pros'     => array( 'Cukup untuk satu keluarga', 'Panel mudah dibaca' ),
				'cons'     => array( 'Ukurannya besar', 'Lebih berat saat dipindah' ),
				'facts'    => array( $fact( 'Kapasitas', '6 liter' ), $fact( 'Daya' ), $fact( 'Garansi' ) ),
				'featured' => true,
			),
			'rice'     => array(
				'name'     => 'Contoh Rice Cooker Serbaguna',
				'photo'    => 'ricecooker',
				'category' => array( 'Kitchen & Dining', 'Rice Cooker' ),
				'summary'  => 'Menanak nasi, mengukus, dan menghangatkan dalam satu alat.',
				'pick_if'  => 'kamu ingin satu alat untuk beberapa cara masak.',
				'skip_if'  => 'kamu hanya perlu menanak nasi.',
				'audience' => 'Dapur rumah sehari-hari',
				'needs'    => array( 'Untuk keluarga', 'Dipakai setiap hari', 'Hemat tempat' ),
				'pros'     => array( 'Beberapa fungsi dalam satu alat' ),
				'cons'     => array( 'Tombolnya perlu dipelajari dulu' ),
				'facts'    => array( $fact( 'Kapasitas' ), $fact( 'Daya' ) ),
				'featured' => true,
			),
			'lamp'     => array(
				'name'     => 'Contoh Lampu Belajar Lipat',
				'photo'    => 'lamp',
				'category' => array( 'Home & Furniture', 'Lampu' ),
				'summary'  => 'Lampu meja yang bisa dilipat untuk kamar kecil.',
				'pick_if'  => 'meja belajarmu juga dipakai untuk hal lain.',
				'skip_if'  => 'kamu perlu menerangi seluruh ruangan.',
				'audience' => 'Pelajar dan pekerja dari rumah',
				'needs'    => array( 'Hemat tempat', 'Mudah dibawa' ),
				'pros'     => array( 'Mudah disimpan', 'Arah cahaya bisa diatur' ),
				'cons'     => array( 'Jangkauan cahayanya terbatas' ),
				'facts'    => array( $fact( 'Tingkat terang' ), $fact( 'Sumber daya' ) ),
				'featured' => true,
			),
			'chair'    => array(
				'name'     => 'Contoh Kursi Belajar Sandaran Tinggi',
				'category' => array( 'Home & Furniture', 'Kursi' ),
				'summary'  => 'Kursi dengan sandaran tinggi untuk duduk lebih lama.',
				'pick_if'  => 'kamu duduk beberapa jam setiap hari.',
				'skip_if'  => 'kamarmu tidak punya ruang untuk kursi besar.',
				'audience' => 'Pelajar dan pekerja dari rumah',
				'needs'    => array( 'Dipakai setiap hari' ),
				'pros'     => array( 'Punggung tersangga penuh' ),
				'cons'     => array( 'Perlu dirakit sendiri' ),
				'facts'    => array( $fact( 'Beban maksimum' ), $fact( 'Bahan' ) ),
			),
			'vacuum'   => array(
				'name'     => 'Contoh Vacuum Cleaner Tegak',
				'category' => array( 'Home Appliances', 'Vacuum Cleaner' ),
				'summary'  => 'Penyedot debu ramping untuk rumah kecil.',
				'pick_if'  => 'rumahmu berlantai keras dan tidak luas.',
				'skip_if'  => 'kamu membersihkan karpet tebal setiap hari.',
				'audience' => 'Rumah kecil dan apartemen',
				'needs'    => array( 'Hemat tempat', 'Mudah dibawa' ),
				'pros'     => array( 'Mudah disimpan', 'Ringan dibawa' ),
				'cons'     => array( 'Wadah debunya kecil' ),
				'facts'    => array( $fact( 'Daya' ), $fact( 'Berat' ), $fact( 'Panjang kabel' ) ),
			),
		);
	}

	/**
	 * @param array<string, int> $ids
	 * @return list<array<string, string>>
	 */
	private static function posts( array $ids ): array {
		$p       = static fn ( string $text ): string => "<!-- wp:paragraph -->\n<p>$text</p>\n<!-- /wp:paragraph -->\n\n";
		$h       = static fn ( string $text ): string => "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">$text</h2>\n<!-- /wp:heading -->\n\n";
		$product = static fn ( string $key ): string => isset( $ids[ $key ] ) ? '<!-- wp:pickme/product ' . wp_json_encode( array( 'productId' => $ids[ $key ] ) ) . " /-->\n\n" : '';
		$compare = static fn ( string ...$keys ): string => '<!-- wp:pickme/compare ' . wp_json_encode( array( 'productIds' => array_values( array_intersect_key( $ids, array_flip( $keys ) ) ) ) ) . " /-->\n\n";
		$note    = "<!-- wp:pickme/disclosure /-->\n\n" . $p( '<em>Ini artikel contoh untuk melihat tampilan. Hapus sebelum situs tayang.</em>' );

		return array(
			array(
				'title'    => 'Contoh: air fryer kecil atau besar, mana yang cocok untukmu?',
				'excerpt'  => 'Perbandingan dua ukuran air fryer berdasarkan jumlah orang dan luas dapur.',
				'format'   => 'perbandingan',
				'category' => 'Kitchen & Dining',
				'content'  => $note . $h( 'Perbedaan utama' ) . $p( 'Ukuran menentukan berapa kali kamu perlu memasak dalam satu waktu makan.' ) . $compare( 'fryer_a', 'fryer_b' ) . $h( 'Pilih yang kecil kalau' ) . $p( 'Kamu tinggal sendiri atau berdua, dan meja dapurmu terbatas.' ) . $h( 'Pilih yang besar kalau' ) . $p( 'Kamu memasak untuk keluarga dan ingin selesai dalam satu kali masak.' ),
			),
			array(
				'title'    => 'Contoh: cara memilih lampu belajar untuk kamar kecil',
				'excerpt'  => 'Tiga hal yang perlu dicek sebelum membeli lampu belajar.',
				'format'   => 'panduan',
				'category' => 'Home & Furniture',
				'content'  => $note . $h( 'Cek luas meja' ) . $p( 'Lampu lipat atau jepit menyisakan ruang untuk buku dan laptop.' ) . $h( 'Cek arah cahaya' ) . $p( 'Lengan yang bisa digerakkan membantu menghindari pantulan di layar.' ) . $h( 'Pilihan kami' ) . $product( 'lamp' ),
			),
			array(
				'title'    => 'Contoh: peralatan rumah untuk ruangan sempit',
				'excerpt'  => 'Alat yang mudah disimpan dan tetap berguna setiap hari.',
				'format'   => 'solusi',
				'category' => 'Home Appliances',
				'content'  => $note . $h( 'Masalahnya' ) . $p( 'Rumah kecil cepat penuh bila setiap alat hanya punya satu fungsi.' ) . $h( 'Untuk lantai' ) . $product( 'vacuum' ) . $h( 'Untuk dapur' ) . $product( 'rice' ),
			),
		);
	}
}
