<?php
/**
 * Fungsi yang boleh dipakai theme. Kesepakatannya ada di docs/data.md.
 */

declare(strict_types=1);

use PickMe\Core\Affiliate\Clicks;
use PickMe\Core\Product\Details;
use PickMe\Core\Product\Finder;
use PickMe\Core\Product\Offers;
use PickMe\Core\Product\PostLinks;
use PickMe\Core\Product\Types;
use PickMe\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

/** @return array<string, mixed>|null */
function pickme_core_get_product( int $id ): ?array {
	$post = get_post( $id );
	if ( ! $post || Types::PRODUCT !== $post->post_type ) {
		return null;
	}
	$term = static function ( string $taxonomy ) use ( $id ): string {
		$terms = get_the_terms( $id, $taxonomy );
		return is_array( $terms ) ? html_entity_decode( $terms[0]->name, ENT_QUOTES ) : '';
	};
	$offers = Offers::for_product( $id );
	$offer  = $offers[0] ?? null;

	return array(
		'id'           => $id,
		'name'         => get_the_title( $post ),
		'url'          => (string) get_permalink( $post ),
		'image_id'     => (int) get_post_thumbnail_id( $post ),
		'brand'        => $term( Types::BRAND ),
		'category'     => $term( Types::CATEGORY ),
		'summary'      => Details::text( $id, 'summary' ),
		'pick_if'      => Details::text( $id, 'pick_if' ),
		'skip_if'      => Details::text( $id, 'skip_if' ),
		'audience'     => Details::text( $id, 'audience' ),
		'pros'         => Details::list( $id, 'pros' ),
		'cons'         => Details::list( $id, 'cons' ),
		'needs'        => array_map( static fn ( WP_Term $t ): string => html_entity_decode( $t->name, ENT_QUOTES ), get_the_terms( $id, Types::NEED ) ?: array() ),
		'facts'        => Details::list( $id, 'facts' ),
		'alternatives' => array_map( intval( ... ), Details::list( $id, 'alternatives' ) ),
		'offer'        => null === $offer ? null : array(
			'id'         => $offer['id'],
			'price'      => $offer['price'],
			'checked_at' => $offer['price_checked'],
			'is_stale'   => Offers::is_stale( $offer['price_checked'] ),
			'url'        => $offer['url'],
			'store_name' => $offer['store_name'],
			'store_type' => $offer['store_type'],
		),
		'is_sample'    => '1' === Details::text( $id, 'sample' ),
	);
}

/** @return list<WP_Term> */
function pickme_core_get_categories( bool $top_only = true ): array {
	return Types::active_categories( $top_only );
}

/** @return list<array{term: WP_Term, children: list<WP_Term>, products: int, posts: int, is_empty: bool}> */
function pickme_core_get_category_tree(): array {
	return Types::tree();
}

/** @return list<int> */
function pickme_core_get_featured_products( int $limit ): array {
	return get_posts(
		array(
			'post_type'      => Types::PRODUCT,
			'posts_per_page' => max( 1, $limit ),
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_key'       => '_pickme_featured',
			'meta_value'     => '1',
		)
	);
}

/** @return list<int> */
function pickme_core_get_popular_products( int $limit ): array {
	return Clicks::popular( 'product_id', Types::PRODUCT, $limit );
}

/** @return list<int> */
function pickme_core_get_popular_posts( int $limit ): array {
	return Clicks::popular( 'post_id', 'post', $limit );
}

/** @return list<int> */
function pickme_core_get_product_posts( int $product_id, int $limit = 6 ): array {
	return PostLinks::posts( $product_id, $limit );
}

/** @return list<int> Produk dari alamat ?produk=slug-a,slug-b. */
function pickme_core_get_compare_ids(): array {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- hanya membaca alamat publik.
	$raw   = isset( $_GET['produk'] ) && is_string( $_GET['produk'] ) ? wp_unslash( $_GET['produk'] ) : '';
	$slugs = array_slice( array_values( array_unique( array_filter( array_map( sanitize_title( ... ), explode( ',', mb_substr( $raw, 0, 800 ) ) ) ) ) ), 0, 4 );
	if ( ! $slugs ) {
		return array();
	}
	return get_posts(
		array(
			'post_type'      => Types::PRODUCT,
			'post_name__in'  => $slugs,
			'orderby'        => 'post_name__in',
			'posts_per_page' => 4,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
}

function pickme_core_get_disclosure(): string {
	return (string) Settings::get( 'disclosure' );
}

/** @return list<WP_Term> Kebutuhan yang punya produk terbit, bisa dibatasi ke satu kategori. */
function pickme_core_get_needs( int $category_id = 0 ): array {
	return Finder::needs( $category_id );
}

/** @return list<array{max: int, label: string}> Nilai 0 berarti tidak dibatasi. */
function pickme_core_get_budgets(): array {
	return Finder::budgets();
}

/** @return array{category: int, needs: list<int>, budget: int, submitted: bool} */
function pickme_core_get_finder_request(): array {
	return Finder::request();
}

/**
 * @param array<string, mixed> $request Hasil pickme_core_get_finder_request().
 * @return list<array{id: int, matches: list<string>, misses: list<string>, in_budget: bool|null}>
 */
function pickme_core_find_products( array $request, int $limit = 3 ): array {
	return Finder::find( $request, $limit );
}
