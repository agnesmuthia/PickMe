<?php
declare(strict_types=1);

namespace PickMe\Core\Seo;

use PickMe\Core\Support\Parse;

defined( 'ABSPATH' ) || exit;

/**
 * Kata kunci, judul SEO, dan meta description artikel.
 *
 * Bila Rank Math aktif, datanya dibaca dari sana dan plugin ini tidak mencetak apa pun,
 * agar tidak ada meta ganda.
 */
final class Meta {
	private const array OWN       = array( 'keyword' => '_pickme_keyword', 'title' => '_pickme_seo_title', 'description' => '_pickme_seo_description' );
	private const array RANK_MATH = array( 'keyword' => 'rank_math_focus_keyword', 'title' => 'rank_math_title', 'description' => 'rank_math_description' );
	private const string MORE     = '_pickme_keywords';

	public static function register(): void {
		add_action( 'rest_api_init', self::rest_field( ... ) );
		add_filter( 'pre_get_document_title', self::title( ... ), 20 );
		add_action( 'wp_head', self::print_description( ... ), 2 );
	}

	public static function rank_math(): bool {
		return defined( 'RANK_MATH_VERSION' );
	}

	/** Plugin SEO lain yang sudah mencetak meta sendiri. */
	private static function has_other(): bool {
		return self::rank_math() || defined( 'WPSEO_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
	}

	/** @return array{keyword: string, keywords: string, title: string, description: string} */
	public static function get( int $id ): array {
		$keys = self::rank_math() ? self::RANK_MATH : self::OWN;
		$data = array_map( static fn ( string $key ): string => (string) get_post_meta( $id, $key, true ), $keys );
		// Rank Math menyimpan beberapa kata kunci dalam satu baris. Yang pertama adalah kata kunci utama.
		$list = Parse::lines( $data['keyword'], ',' );
		$more = self::rank_math() ? array_slice( $list, 1 ) : array();
		return array(
			'keyword'     => self::rank_math() ? ( $list[0] ?? '' ) : $data['keyword'],
			'keywords'    => $more ? implode( ', ', $more ) : (string) get_post_meta( $id, self::MORE, true ),
			// Pola seperti %title% diisi Rank Math sendiri.
			'title'       => str_contains( $data['title'], '%' ) ? '' : $data['title'],
			'description' => str_contains( $data['description'], '%' ) ? '' : $data['description'],
		);
	}

	/** @param array<string, mixed> $raw */
	public static function save( int $id, array $raw ): void {
		$keys = ( self::rank_math() ? self::RANK_MATH : self::OWN ) + array( 'keywords' => self::MORE );
		foreach ( $keys as $field => $key ) {
			if ( ! isset( $raw[ $field ] ) || ! is_string( $raw[ $field ] ) ) {
				continue;
			}
			$value = mb_substr( trim( sanitize_text_field( $raw[ $field ] ) ), 0, 400 );
			if ( '' === $value ) {
				delete_post_meta( $id, $key );
			} else {
				update_post_meta( $id, $key, wp_slash( $value ) );
			}
		}
	}

	/** Meta description yang benar-benar dipakai: isian admin, lalu kutipan artikel. */
	public static function description( int $id ): string {
		return self::get( $id )['description'] ?: trim( wp_strip_all_tags( (string) get_post_field( 'post_excerpt', $id ) ) );
	}

	public static function rest_field(): void {
		register_rest_field(
			'post',
			'pickme_seo',
			array(
				'get_callback'    => static fn ( array $post ): array => self::get( (int) $post['id'] ),
				'update_callback' => static function ( mixed $value, \WP_Post $post ): void {
					// Saat Rank Math aktif, kotaknya sendiri yang menyimpan.
					if ( is_array( $value ) && ! self::rank_math() ) {
						self::save( $post->ID, $value );
					}
				},
				'schema'          => array(
					'type'       => 'object',
					'context'    => array( 'edit' ),
					'properties' => array_fill_keys( array( 'keyword', 'keywords', 'title', 'description' ), array( 'type' => 'string' ) ),
				),
			)
		);
	}

	public static function title( string $title ): string {
		if ( '' !== $title || self::has_other() || ! is_singular( 'post' ) ) {
			return $title;
		}
		$own = self::get( get_queried_object_id() )['title'];
		return '' === $own ? $title : esc_html( $own );
	}

	public static function print_description(): void {
		if ( self::has_other() ) {
			return;
		}
		$text = match ( true ) {
			is_singular()                         => self::description( get_queried_object_id() ),
			is_tax() || is_category() || is_tag() => trim( wp_strip_all_tags( term_description() ) ),
			default                               => '',
		};
		if ( '' !== $text ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( wp_html_excerpt( $text, 300 ) ) );
		}
	}
}
