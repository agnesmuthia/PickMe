<?php
declare(strict_types=1);

namespace PickMe\Core\Product;

use PickMe\Core\Support\Db;

defined( 'ABSPATH' ) || exit;

/** Mencatat produk yang dimuat setiap artikel, dibaca dari blok PickMe saat artikel disimpan. */
final class PostLinks {
	public static function register(): void {
		add_action( 'save_post_post', self::sync( ... ), 10, 2 );
		add_action( 'before_delete_post', self::forget( ... ) );
	}

	public static function sync( int $post_id, \WP_Post $post ): void {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		global $wpdb;
		$table = Db::table( 'post_products' );
		$wpdb->delete( $table, array( 'post_id' => $post_id ), '%d' );
		foreach ( self::extract( parse_blocks( $post->post_content ) ) as $product_id ) {
			$wpdb->insert( $table, array( 'post_id' => $post_id, 'product_id' => $product_id ), '%d' );
		}
	}

	/**
	 * @param array<int, array<string, mixed>> $blocks
	 * @return list<int>
	 */
	public static function extract( array $blocks ): array {
		$ids = array();
		foreach ( $blocks as $block ) {
			$attrs = (array) ( $block['attrs'] ?? array() );
			array_push(
				$ids,
				...match ( $block['blockName'] ?? '' ) {
					'pickme/product' => array( $attrs['productId'] ?? 0 ),
					'pickme/compare' => array_values( (array) ( $attrs['productIds'] ?? array() ) ),
					default          => array(),
				},
				...self::extract( (array) ( $block['innerBlocks'] ?? array() ) ),
			);
		}
		return array_values( array_unique( array_filter( array_map( intval( ... ), $ids ), static fn ( int $v ): bool => $v > 0 ) ) );
	}

	/** @return list<int> */
	public static function posts( int $product_id, int $limit ): array {
		global $wpdb;
		return array_map(
			intval( ... ),
			$wpdb->get_col(
				$wpdb->prepare(
					"SELECT p.ID FROM %i l JOIN {$wpdb->posts} p ON p.ID = l.post_id WHERE l.product_id = %d AND p.post_status = 'publish' ORDER BY p.post_date DESC LIMIT %d",
					Db::table( 'post_products' ),
					$product_id,
					max( 1, $limit )
				)
			)
		);
	}

	public static function forget( int $post_id ): void {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE post_id = %d OR product_id = %d', Db::table( 'post_products' ), $post_id, $post_id ) );
		if ( Types::PRODUCT === get_post_type( $post_id ) ) {
			Offers::delete_for_product( $post_id );
		}
	}
}
