<?php
declare(strict_types=1);

namespace PickMe\Core\Seo;

use PickMe\Core\Product\Details;
use PickMe\Core\Product\Types;

defined( 'ABSPATH' ) || exit;

/** Hanya hal yang tidak diketahui plugin SEO umum. Judul, deskripsi, dan peta situs ditangani Rank Math. */
final class Seo {
	public static function register(): void {
		add_action( 'wp_head', self::product_schema( ... ), 30 );
		add_filter( 'wp_robots', self::robots( ... ) );
		add_filter( 'rank_math/frontend/robots', self::rank_math_robots( ... ) );
		add_filter( 'wp_sitemaps_posts_query_args', self::sitemap( ... ), 10, 2 );
		add_filter( 'rank_math/sitemap/entry', self::rank_math_entry( ... ), 10, 3 );
	}

	/** Produk contoh, perbandingan rakitan pengunjung, dan kategori yang masih kosong tidak masuk Google. */
	public static function is_hidden(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return isset( $_GET['produk'] ) || ( is_tax( Types::CATEGORY ) && ! have_posts() ) || ( is_singular() && '1' === Details::text( get_queried_object_id(), 'sample' ) );
	}

	/** @param array<string, mixed> $robots @return array<string, mixed> */
	public static function robots( array $robots ): array {
		return self::is_hidden() ? array( 'noindex' => true, 'follow' => true ) : $robots;
	}

	/** @param mixed $robots */
	public static function rank_math_robots( mixed $robots ): mixed {
		return self::is_hidden() ? array( 'index' => 'noindex', 'follow' => 'follow' ) : $robots;
	}

	/** @param array<string, mixed> $args @return array<string, mixed> */
	public static function sitemap( array $args, string $post_type ): array {
		if ( in_array( $post_type, array( Types::PRODUCT, 'post' ), true ) ) {
			$args['meta_query'][] = array( 'key' => '_pickme_sample', 'compare' => 'NOT EXISTS' );
		}
		return $args;
	}

	public static function rank_math_entry( mixed $entry, string $type, mixed $item ): mixed {
		return 'post' === $type && is_object( $item ) && '1' === Details::text( (int) ( $item->ID ?? 0 ), 'sample' ) ? false : $entry;
	}

	public static function product_schema(): void {
		if ( ! is_singular( Types::PRODUCT ) ) {
			return;
		}
		$data = self::build( (array) pickme_core_get_product( get_queried_object_id() ) );
		if ( $data ) {
			echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n";
		}
	}

	/**
	 * Google meminta offers, review, atau aggregateRating. PickMe hanya punya harga yang dicek sendiri,
	 * jadi schema keluar hanya bila harga itu ada dan masih baru. Rating toko tidak diklaim sebagai rating PickMe.
	 *
	 * @param array<string, mixed> $product
	 * @return array<string, mixed>|null
	 */
	public static function build( array $product ): ?array {
		$offer = $product['offer'] ?? null;
		if ( ! $offer || ! $offer['price'] || $offer['is_stale'] || $product['is_sample'] ) {
			return null;
		}
		$image = $product['image_id'] ? wp_get_attachment_image_url( $product['image_id'], 'full' ) : false;
		return array_filter(
			array(
				'@context'           => 'https://schema.org',
				'@type'              => 'Product',
				'name'               => html_entity_decode( $product['name'], ENT_QUOTES ),
				'url'                => $product['url'],
				'description'        => $product['summary'],
				'image'              => $image ?: '',
				'brand'              => '' !== $product['brand'] ? array( '@type' => 'Brand', 'name' => $product['brand'] ) : '',
				'additionalProperty' => array_values(
					array_map(
						static fn ( array $f ): array => array( '@type' => 'PropertyValue', 'name' => $f['label'], 'value' => $f['value'] ),
						array_filter( $product['facts'], static fn ( array $f ): bool => 'verified' === $f['status'] )
					)
				),
				'offers'             => array(
					'@type'         => 'Offer',
					'price'         => $offer['price'],
					'priceCurrency' => 'IDR',
					'url'           => $product['url'],
				),
			)
		);
	}
}
