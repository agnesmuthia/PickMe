<?php
declare(strict_types=1);

namespace PickMe\Core\Growth;

use PickMe\Core\Article\Analyzer;
use PickMe\Core\Article\Text;
use PickMe\Core\Product\Types;
use PickMe\Core\Seo\Meta;

defined( 'ABSPATH' ) || exit;

/** Artikel yang belum ditaut dari artikel lain, beserta artikel yang cocok untuk menautkannya. */
final class InnerLinks {
	/** @return array{total: int, lonely: list<array{post: \WP_Post, from: list<int>}>} */
	public static function report( int $limit = 15 ): array {
		$posts  = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 300 ) );
		$linked = array();
		foreach ( $posts as $post ) {
			$own = self::path( (string) get_permalink( $post ) );
			foreach ( Text::from( $post->post_content )->links as $link ) {
				$path = self::path( $link );
				if ( $path !== $own ) {
					$linked[ $path ] = true;
				}
			}
		}
		$lonely = array_filter( $posts, static fn ( \WP_Post $p ): bool => ! isset( $linked[ self::path( (string) get_permalink( $p ) ) ] ) );
		$found  = array();
		foreach ( array_slice( $lonely, 0, $limit ) as $post ) {
			$terms   = get_the_terms( $post, Types::CATEGORY );
			$related = Analyzer::suggest_links( Meta::get( $post->ID ) + array( 'id' => $post->ID, 'post_title' => $post->post_title, 'categories' => is_array( $terms ) ? array_column( $terms, 'term_id' ) : array() ), 10 );
			$from    = array_map( static fn ( array $r ): int => url_to_postid( $r['url'] ), array_filter( $related, static fn ( array $r ): bool => 'Artikel' === $r['type'] ) );
			$found[] = array( 'post' => $post, 'from' => array_slice( array_values( array_filter( $from ) ), 0, 3 ) );
		}
		return array( 'total' => count( $posts ), 'lonely' => $found );
	}

	private static function path( string $url ): string {
		return \PickMe\Core\Support\Site::is_own_url( $url ) ? untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) ) : $url;
	}
}
