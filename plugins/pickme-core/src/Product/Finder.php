<?php
declare(strict_types=1);

namespace PickMe\Core\Product;

defined( 'ABSPATH' ) || exit;

/**
 * "Cari yang cocok untukmu": kategori, kebutuhan, dan anggaran menjadi beberapa pilihan.
 *
 * Urutan hasil tidak memakai besaran komisi.
 */
final class Finder {
	private const int MAX_CANDIDATES = 500;

	/** @return list<\WP_Term> Kebutuhan yang benar-benar punya produk terbit. */
	public static function needs( int $category_id ): array {
		$args = array( 'taxonomy' => Types::NEED, 'hide_empty' => true, 'orderby' => 'name' );
		if ( $category_id ) {
			$ids = self::candidates( $category_id );
			if ( ! $ids ) {
				return array();
			}
			$args['object_ids'] = $ids;
		}
		$terms = get_terms( $args );
		if ( ! is_array( $terms ) ) {
			return array();
		}
		// object_ids dapat mengulang istilah yang sama.
		return array_values( array_column( $terms, null, 'term_id' ) );
	}

	/** @return list<array{max: int, label: string}> */
	public static function budgets(): array {
		$list = array();
		foreach ( (array) apply_filters( 'pickme_core_budgets', array( 100000, 300000, 500000, 1000000 ) ) as $max ) {
			$list[] = array( 'max' => (int) $max, 'label' => 'Sampai Rp' . number_format( (int) $max, 0, ',', '.' ) );
		}
		$list[] = array( 'max' => 0, 'label' => 'Tidak dibatasi' );
		return $list;
	}

	/** @return array{category: int, needs: list<int>, budget: int, submitted: bool} */
	public static function request(): array {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- hanya membaca alamat publik.
		$category = is_string( $_GET['pm_kategori'] ?? null ) ? sanitize_title( wp_unslash( $_GET['pm_kategori'] ) ) : '';
		$needs    = wp_unslash( $_GET['pm_butuh'] ?? array() );
		$budget   = is_string( $_GET['pm_anggaran'] ?? null ) ? absint( wp_unslash( $_GET['pm_anggaran'] ) ) : 0;
		$sent     = isset( $_GET['pm_kategori'] ) || isset( $_GET['pm_butuh'] ) || isset( $_GET['pm_anggaran'] );
		// phpcs:enable

		$slugs = is_array( $needs ) ? array_filter( $needs, is_string( ... ) ) : explode( ',', mb_substr( (string) $needs, 0, 400 ) );
		$slugs = array_slice( array_values( array_unique( array_filter( array_map( sanitize_title( ... ), $slugs ) ) ) ), 0, 6 );
		$id_of = static fn ( string $slug, string $taxonomy ): int => get_term_by( 'slug', $slug, $taxonomy )->term_id ?? 0;
		return array(
			'category'  => '' === $category ? 0 : $id_of( $category, Types::CATEGORY ),
			'needs'     => array_values( array_filter( array_map( static fn ( string $slug ): int => $id_of( $slug, Types::NEED ), $slugs ) ) ),
			'budget'    => $budget,
			'submitted' => $sent,
		);
	}

	/**
	 * @param array<string, mixed> $request
	 * @return list<array{id: int, matches: list<string>, misses: list<string>, in_budget: bool|null}>
	 */
	public static function find( array $request, int $limit ): array {
		$budget = max( 0, (int) ( $request['budget'] ?? 0 ) );
		$wanted = array();
		foreach ( (array) ( $request['needs'] ?? array() ) as $id ) {
			$term = get_term( (int) $id, Types::NEED );
			if ( $term instanceof \WP_Term ) {
				$wanted[ $term->term_id ] = html_entity_decode( $term->name, ENT_QUOTES );
			}
		}

		$found = array();
		foreach ( self::candidates( (int) ( $request['category'] ?? 0 ) ) as $position => $id ) {
			$terms   = get_the_terms( $id, Types::NEED );
			$owned   = is_array( $terms ) ? array_column( $terms, 'term_id' ) : array();
			$matches = array_intersect_key( $wanted, array_flip( $owned ) );
			if ( $wanted && ! $matches ) {
				continue;
			}
			$offer = Offers::for_product( $id )[0] ?? null;
			$price = $offer && ! Offers::is_stale( $offer['price_checked'] ) ? $offer['price'] : null;
			$fits  = null === $price ? null : ( 0 === $budget || $price <= $budget );
			if ( false === $fits ) {
				continue;
			}
			$found[] = array(
				'sort'   => array( -count( $matches ), true === $fits ? 0 : 1, '1' === Details::text( $id, 'featured' ) ? 0 : 1, $position ),
				'result' => array(
					'id'        => $id,
					'matches'   => array_values( $matches ),
					'misses'    => array_values( array_diff_key( $wanted, $matches ) ),
					'in_budget' => $fits,
				),
			);
		}
		usort( $found, static fn ( array $a, array $b ): int => $a['sort'] <=> $b['sort'] );
		return array_column( array_slice( $found, 0, max( 1, $limit ) ), 'result' );
	}

	/** @return list<int> Produk terbit, terbaru lebih dulu. */
	private static function candidates( int $category_id ): array {
		return get_posts(
			array(
				'post_type'      => Types::PRODUCT,
				'posts_per_page' => self::MAX_CANDIDATES,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				...( $category_id ? array( 'tax_query' => array( array( 'taxonomy' => Types::CATEGORY, 'terms' => $category_id ) ) ) : array() ),
			)
		);
	}
}
