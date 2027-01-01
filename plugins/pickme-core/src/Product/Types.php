<?php
declare(strict_types=1);

namespace PickMe\Core\Product;

defined( 'ABSPATH' ) || exit;

/** Jenis konten, taksonomi, dan kategori awal. */
final class Types {
	public const string PRODUCT  = 'pickme_product';
	public const string CATEGORY = 'pickme_category';
	public const string BRAND    = 'pickme_brand';
	public const string FORMAT   = 'pickme_format';
	public const string NEED     = 'pickme_need';

	/** Kebutuhan awal untuk "Cari yang cocok untukmu". Admin bebas mengubahnya. */
	private const array NEEDS = array( 'Hemat tempat', 'Hemat listrik', 'Untuk 1 sampai 2 orang', 'Untuk keluarga', 'Mudah dibersihkan', 'Mudah dibawa', 'Untuk pemula', 'Dipakai setiap hari' );

	private const array FORMATS = array(
		'rekomendasi'  => 'Rekomendasi',
		'perbandingan' => 'Perbandingan',
		'panduan'      => 'Panduan Belanja',
		'anggaran'     => 'Sesuai Anggaran',
		'solusi'       => 'Solusi Masalah',
	);

	/** Tiga kategori pertama yang aktif sejak awal, sesuai rencana. */
	private const array ACTIVE = array( 'Kitchen & Dining', 'Home & Furniture', 'Home Appliances' );

	private const array CATEGORIES = array(
		'Electronics & Mobile'         => array( 'Smartphone', 'HP Android', 'iPhone', 'Tablet', 'Charger', 'Power Bank', 'Casing', 'Screen Protector', 'Aksesori Smartphone' ),
		'Computers & Laptops'          => array( 'Laptop', 'Laptop Gaming', 'Laptop Mahasiswa', 'Laptop Kerja', 'Desktop PC', 'Monitor', 'Keyboard', 'Mouse', 'Printer', 'Storage dan SSD', 'Komponen Komputer' ),
		'Audio & Gaming'               => array( 'Earbuds', 'Headphone', 'Speaker', 'Microphone', 'Gaming Headset', 'Game Controller', 'Gaming Accessories', 'Console' ),
		'Home Appliances'              => array( 'Vacuum Cleaner', 'Mesin Cuci', 'Kipas Angin', 'AC', 'Setrika', 'Air Purifier', 'Peralatan Listrik Rumah Tangga' ),
		'Kitchen & Dining'             => array( 'Air Fryer', 'Blender', 'Rice Cooker', 'Mixer', 'Oven', 'Kompor', 'Peralatan Memasak', 'Peralatan Makan' ),
		'Beauty & Personal Care'       => array( 'Skincare', 'Makeup', 'Haircare', 'Bodycare', 'Parfum', 'Beauty Tools', 'Personal Grooming' ),
		'Fashion & Accessories'        => array( 'Pakaian Wanita', 'Pakaian Pria', 'Tas', 'Jam Tangan', 'Aksesori Fashion', 'Pakaian Kerja', 'Busana Kasual' ),
		'Shoes & Sportswear'           => array( 'Sneakers', 'Sepatu Olahraga', 'Sepatu Kerja', 'Sepatu Wanita', 'Sepatu Pria', 'Sandal', 'Sportswear' ),
		'Home & Furniture'             => array( 'Furniture', 'Kasur', 'Meja', 'Kursi', 'Lemari', 'Lampu', 'Dekorasi', 'Storage', 'Perlengkapan Kamar Mandi' ),
		'Baby, Kids & Toys'            => array( 'Perlengkapan Bayi', 'Stroller', 'Mainan Edukasi', 'Perlengkapan Anak', 'Peralatan Sekolah', 'Perlengkapan Nursery' ),
		'Automotive & Motorcycle'      => array( 'Aksesori Mobil', 'Aksesori Motor', 'Dashcam', 'Perawatan Kendaraan', 'Perlengkapan Berkendara', 'Peralatan Keselamatan' ),
		'Health, Fitness & Lifestyle'  => array( 'Peralatan Fitness', 'Yoga', 'Olahraga', 'Perlengkapan Traveling', 'Outdoor', 'Peralatan Produktivitas', 'Lifestyle Accessories' ),
	);

	public static function register(): void {
		add_action( 'init', self::register_types( ... ), 5 );
		// Ringkasan produk menjadi kutipan, jadi admin tidak menulis dua kali.
		add_filter(
			'get_the_excerpt',
			static fn ( mixed $text, mixed $post = null ): mixed => $post instanceof \WP_Post && self::PRODUCT === $post->post_type && '' === $post->post_excerpt ? Details::text( $post->ID, 'summary' ) : $text,
			5,
			2
		);
	}

	public static function register_types(): void {
		register_post_type(
			self::PRODUCT,
			array(
				'labels'        => array(
					'name'               => 'Produk',
					'singular_name'      => 'Produk',
					'add_new'            => 'Tambah produk',
					'add_new_item'       => 'Tambah produk',
					'edit_item'          => 'Edit produk',
					'new_item'           => 'Produk baru',
					'view_item'          => 'Lihat produk',
					'search_items'       => 'Cari produk',
					'not_found'          => 'Belum ada produk.',
					'not_found_in_trash' => 'Tidak ada produk di tempat sampah.',
					'all_items'          => 'Produk',
				),
				'public'        => true,
				'show_in_menu'  => 'pickme',
				'show_in_rest'  => true,
				'has_archive'   => 'produk',
				'rewrite'       => array(
					'slug'       => 'produk',
					'with_front' => false,
				),
				'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'author' ),
				'taxonomies'    => array( self::CATEGORY, self::BRAND, self::NEED ),
				'menu_icon'     => 'dashicons-products',
			)
		);

		self::taxonomy( self::CATEGORY, array( self::PRODUCT, 'post' ), 'Kategori PickMe', 'kategori', true );
		self::taxonomy( self::BRAND, array( self::PRODUCT ), 'Merek', 'merek', false );
		self::taxonomy( self::FORMAT, array( 'post' ), 'Format Artikel', 'format', true );
		// Tanpa halaman arsip, agar tidak ada halaman tipis di Google.
		self::taxonomy( self::NEED, array( self::PRODUCT ), 'Kebutuhan', 'kebutuhan', true, false );

		foreach ( array( 'pickme_active', 'pickme_order', 'pickme_image_id' ) as $key ) {
			register_term_meta( self::CATEGORY, $key, array( 'type' => 'string', 'single' => true, 'show_in_rest' => false ) );
		}
	}

	/** @param list<string> $objects */
	private static function taxonomy( string $name, array $objects, string $label, string $slug, bool $tree, bool $pages = true ): void {
		register_taxonomy(
			$name,
			$objects,
			array(
				'labels'            => array(
					'name'          => $label,
					'singular_name' => $label,
					'all_items'     => 'Semua',
					'edit_item'     => "Edit $label",
					'add_new_item'  => "Tambah $label",
					'search_items'  => "Cari $label",
					'parent_item'   => 'Induk',
				),
				'public'            => $pages,
				'show_ui'           => true,
				'hierarchical'      => $tree,
				'show_in_rest'      => true,
				'show_admin_column' => $pages,
				'show_in_menu'      => false,
				'rewrite'           => $pages ? array(
					'slug'         => $slug,
					'with_front'   => false,
					'hierarchical' => $tree,
				) : false,
			)
		);
	}

	/** Mengisi kategori awal satu kali saja, agar kategori yang dihapus admin tidak kembali. */
	public static function seed_terms(): void {
		if ( get_option( 'pickme_core_seeded' ) ) {
			return;
		}
		foreach ( self::FORMATS as $slug => $name ) {
			if ( ! term_exists( $slug, self::FORMAT ) ) {
				wp_insert_term( $name, self::FORMAT, array( 'slug' => $slug ) );
			}
		}
		foreach ( self::NEEDS as $name ) {
			self::ensure_term( $name, 0, self::NEED );
		}
		$order = 0;
		foreach ( self::CATEGORIES as $name => $children ) {
			++$order;
			$parent = self::ensure_term( $name, 0 );
			if ( ! $parent ) {
				continue;
			}
			update_term_meta( $parent, 'pickme_order', (string) $order );
			update_term_meta( $parent, 'pickme_active', in_array( $name, self::ACTIVE, true ) ? '1' : '0' );
			foreach ( $children as $i => $child ) {
				$id = self::ensure_term( $child, $parent );
				if ( $id ) {
					update_term_meta( $id, 'pickme_order', (string) ( $i + 1 ) );
				}
			}
		}
		update_option( 'pickme_core_seeded', '1' );
	}

	public static function ensure_term( string $name, int $parent, string $taxonomy = self::CATEGORY ): int {
		// WordPress menyimpan "&" sebagai "&amp;", dan term_exists() mencocokkan keduanya.
		$found = term_exists( $name, $taxonomy, $parent );
		if ( $found ) {
			return (int) $found['term_id'];
		}
		$made = wp_insert_term( $name, $taxonomy, array( 'parent' => $parent ) );
		return is_wp_error( $made ) ? 0 : (int) $made['term_id'];
	}

	public static function is_active( \WP_Term $term ): bool {
		if ( '0' === get_term_meta( $term->term_id, 'pickme_active', true ) ) {
			return false;
		}
		$parent = $term->parent ? get_term( $term->parent, self::CATEGORY ) : null;
		return $parent instanceof \WP_Term ? self::is_active( $parent ) : true;
	}

	/** @return list<\WP_Term> */
	public static function active_categories( bool $top_only ): array {
		$terms = get_terms(
			array(
				'taxonomy'   => self::CATEGORY,
				'hide_empty' => false,
				...( $top_only ? array( 'parent' => 0 ) : array() ),
			)
		);
		if ( ! is_array( $terms ) ) {
			return array();
		}
		$terms = array_values( array_filter( $terms, self::is_active( ... ) ) );
		usort( $terms, static fn ( \WP_Term $a, \WP_Term $b ): int => array( (int) get_term_meta( $a->term_id, 'pickme_order', true ), $a->name ) <=> array( (int) get_term_meta( $b->term_id, 'pickme_order', true ), $b->name ) );
		return $terms;
	}
}
