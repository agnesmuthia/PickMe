<?php
/**
 * Satu-satunya penghubung tema dengan plugin Pickme Core.
 * Bila nama data di plugin berubah, cukup file ini yang disesuaikan.
 */

declare(strict_types=1);

namespace PickMe\Theme;

defined( 'ABSPATH' ) || exit;

const PRODUCT  = 'pickme_product';
const CATEGORY = 'pickme_category';
const BRAND    = 'pickme_brand';
const FORMAT   = 'pickme_format';

enum FactStatus: string {
	case Verified = 'verified';
	case Review   = 'review';
	case Missing  = 'missing';
	case Outdated = 'outdated';

	public function label(): string {
		return match ( $this ) {
			self::Verified => 'Terverifikasi',
			self::Review   => 'Perlu dicek',
			self::Missing  => 'Sumber belum ada',
			self::Outdated => 'Perlu diperbarui',
		};
	}
}

final readonly class Fact {
	public function __construct(
		public string $label,
		public string $value,
		public FactStatus $status,
		public string $source_url = '',
		public string $checked_at = '',
	) {}
}

final readonly class Offer {
	public function __construct(
		public int $id,
		public ?int $price,
		public string $checked_at,
		public bool $is_stale,
		public string $url,
		public string $store_name,
	) {}
}

final readonly class Product {
	/**
	 * @param list<string> $pros
	 * @param list<string> $cons
	 * @param list<Fact>   $facts
	 */
	public function __construct(
		public int $id,
		public string $name,
		public string $permalink,
		public string $summary,
		public string $pick_if,
		public string $skip_if,
		public string $audience,
		public array $pros,
		public array $cons,
		public array $facts,
		public ?Offer $offer,
		public bool $is_sample,
		public string $slug = '',
		public string $brand = '',
		/** @var list<int> */
		public array $alternatives = array(),
	) {}

	public static function find( int $id ): ?self {
		static $cache = array();
		if ( array_key_exists( $id, $cache ) ) {
			return $cache[ $id ];
		}
		$post = get_post( $id );
		if ( ! $post || PRODUCT !== $post->post_type || ( 'publish' !== $post->post_status && ! current_user_can( 'read_post', $id ) ) ) {
			return $cache[ $id ] = null;
		}
		$raw  = function_exists( 'pickme_core_get_product' ) ? (array) pickme_core_get_product( $id ) : array();
		$text = static fn ( string $key ): string => is_scalar( $raw[ $key ] ?? null ) ? trim( (string) $raw[ $key ] ) : '';
		$list = static fn ( string $key ): array => array_values( array_filter( array_map( static fn ( $v ): string => is_scalar( $v ) ? trim( (string) $v ) : '', (array) ( $raw[ $key ] ?? array() ) ), strlen( ... ) ) );

		$facts = array();
		foreach ( (array) ( $raw['facts'] ?? array() ) as $row ) {
			$value   = trim( (string) ( $row['value'] ?? '' ) );
			$facts[] = new Fact(
				label: (string) ( $row['label'] ?? '' ),
				value: $value,
				// Nilai kosong tidak pernah boleh tampil sebagai terverifikasi.
				status: '' === $value ? FactStatus::Missing : ( FactStatus::tryFrom( (string) ( $row['status'] ?? '' ) ) ?? FactStatus::Review ),
				source_url: (string) ( $row['source_url'] ?? '' ),
				checked_at: (string) ( $row['checked_at'] ?? '' ),
			);
		}

		$offer = null;
		if ( ! empty( $raw['offer'] ) && is_array( $raw['offer'] ) ) {
			$o     = $raw['offer'];
			$offer = new Offer(
				id: (int) ( $o['id'] ?? 0 ),
				price: isset( $o['price'] ) && (int) $o['price'] > 0 ? (int) $o['price'] : null,
				checked_at: (string) ( $o['checked_at'] ?? '' ),
				is_stale: (bool) ( $o['is_stale'] ?? false ),
				url: (string) ( $o['url'] ?? '' ),
				store_name: (string) ( $o['store_name'] ?? '' ),
			);
		}

		return $cache[ $id ] = new self(
			id: $id,
			name: get_the_title( $post ),
			permalink: (string) get_permalink( $post ),
			summary: $text( 'summary' ) ?: ( has_excerpt( $post ) ? get_the_excerpt( $post ) : '' ),
			pick_if: $text( 'pick_if' ),
			skip_if: $text( 'skip_if' ),
			audience: $text( 'audience' ),
			pros: $list( 'pros' ),
			cons: $list( 'cons' ),
			facts: $facts,
			offer: $offer,
			is_sample: (bool) ( $raw['is_sample'] ?? false ),
			slug: $post->post_name,
			brand: $text( 'brand' ),
			alternatives: array_map( 'absint', (array) ( $raw['alternatives'] ?? array() ) ),
		);
	}

	/**
	 * @param array<int|string> $ids
	 * @return list<self>
	 */
	public static function many( array $ids ): array {
		$ids = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
		if ( $ids ) {
			_prime_post_caches( $ids );
		}
		return array_values( array_filter( array_map( self::find( ... ), $ids ) ) );
	}
}

/** @return list<int> Produk pilihan editor. Kosong bila plugin belum aktif. */
function featured_ids( int $limit ): array {
	return function_exists( 'pickme_core_get_featured_products' ) ? array_map( 'intval', pickme_core_get_featured_products( $limit ) ) : array();
}

/** @return list<int> Urutan berdasarkan klik yang tercatat. Kosong bila belum ada klik. */
function popular_product_ids( int $limit ): array {
	return function_exists( 'pickme_core_get_popular_products' ) ? array_map( 'intval', pickme_core_get_popular_products( $limit ) ) : array();
}

/** @return list<int> */
function popular_post_ids( int $limit ): array {
	return function_exists( 'pickme_core_get_popular_posts' ) ? array_map( 'intval', pickme_core_get_popular_posts( $limit ) ) : array();
}

/** @return list<int> */
function product_ids( array $args = array() ): array {
	if ( ! post_type_exists( PRODUCT ) ) {
		return array();
	}
	return get_posts(
		array(
			'post_type'      => PRODUCT,
			'post_status'    => 'publish',
			'posts_per_page' => 4,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			...$args,
		)
	);
}

/** @return list<\WP_Term> Kebutuhan yang sudah punya produk, untuk "Cari yang cocok untukmu". */
function finder_needs(): array {
	return function_exists( 'pickme_core_get_needs' ) ? array_values( array_filter( (array) pickme_core_get_needs(), static fn ( $t ): bool => $t instanceof \WP_Term ) ) : array();
}

/** @return array<int, string> Batas harga => tulisan. */
function finder_budgets(): array {
	return function_exists( 'pickme_core_get_budgets' ) ? array_column( (array) pickme_core_get_budgets(), 'label', 'max' ) : array();
}

/** @return array{category: int, needs: list<int>, budget: int, submitted: bool} */
function finder_request(): array {
	static $request = null;
	return $request ??= ( function_exists( 'pickme_core_get_finder_request' ) ? (array) pickme_core_get_finder_request() : array() ) + array( 'category' => 0, 'needs' => array(), 'budget' => 0, 'submitted' => false );
}

/** @return list<array{product: Product, matches: list<string>, misses: list<string>, in_budget: ?bool}> */
function finder_results( int $limit = 3 ): array {
	$out = array();
	foreach ( function_exists( 'pickme_core_find_products' ) ? (array) pickme_core_find_products( finder_request(), $limit ) : array() as $row ) {
		$product = Product::find( (int) ( $row['id'] ?? 0 ) );
		if ( $product ) {
			$out[] = array( 'product' => $product, 'matches' => (array) ( $row['matches'] ?? array() ), 'misses' => (array) ( $row['misses'] ?? array() ), 'in_budget' => $row['in_budget'] ?? null );
		}
	}
	return $out;
}

/** @return list<\WP_Term> Kategori utama yang aktif, sesuai urutan dari dashboard. */
function active_categories(): array {
	return function_exists( 'pickme_core_get_categories' ) ? array_values( pickme_core_get_categories( true ) ) : array();
}

/** Kategori tanpa produk dan artikel terbit, termasuk di subkategorinya. */
function is_coming_soon( \WP_Term $term ): bool {
	static $empty = null;
	$empty ??= function_exists( 'pickme_core_get_category_tree' ) ? array_column( array_map( static fn ( array $row ): array => array( $row['term']->term_id, (bool) $row['is_empty'] ), pickme_core_get_category_tree() ), 1, 0 ) : array();
	return $empty[ $term->term_id ] ?? 0 === array_sum( wp_list_pluck( array( $term, ...child_categories( $term ) ), 'count' ) );
}

/** @return list<\WP_Term> Subkategori aktif dari satu kategori. */
function child_categories( \WP_Term $parent ): array {
	$all = function_exists( 'pickme_core_get_categories' ) ? pickme_core_get_categories( false ) : array();
	return array_values( array_filter( $all, static fn ( \WP_Term $t ): bool => $t->parent === $parent->term_id ) );
}

/** @return list<int> Artikel yang memuat produk ini. */
function product_post_ids( int $product_id, int $limit ): array {
	return function_exists( 'pickme_core_get_product_posts' ) ? array_map( 'intval', pickme_core_get_product_posts( $product_id, $limit ) ) : array();
}

/** @return list<int> Produk dari alamat ?produk=slug-a,slug-b. */
function compare_ids(): array {
	return function_exists( 'pickme_core_get_compare_ids' ) ? array_map( 'intval', pickme_core_get_compare_ids() ) : array();
}

function disclosure(): string {
	$text = function_exists( 'pickme_core_get_disclosure' ) ? trim( (string) pickme_core_get_disclosure() ) : '';
	return '' !== $text ? $text : 'Halaman ini memuat link affiliate. Kami bisa mendapat komisi kalau kamu membeli lewat link tersebut, tanpa biaya tambahan untukmu.';
}

function first_category( int $post_id ): ?\WP_Term {
	$terms = taxonomy_exists( CATEGORY ) ? get_the_terms( $post_id, CATEGORY ) : false;
	return is_array( $terms ) ? $terms[0] : null;
}
