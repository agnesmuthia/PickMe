<?php
declare(strict_types=1);

namespace PickMe\Core\Article;

use PickMe\Core\Product\Types;
use PickMe\Core\Seo\Meta;

use const PickMe\Core\FILE;
use const PickMe\Core\VERSION;

defined( 'ABSPATH' ) || exit;

/** Membuat draft artikel dan memeriksa tulisan langsung di editor. Semua berjalan tanpa AI. */
final class Studio {
	public static function register(): void {
		add_action( 'rest_api_init', self::routes( ... ) );
		add_action( 'enqueue_block_editor_assets', self::editor_assets( ... ) );
	}

	public static function routes(): void {
		$text = array( 'type' => 'string', 'default' => '' );
		register_rest_route(
			'pickme/v1',
			'/analyze',
			array(
				'methods'             => 'POST',
				'callback'            => self::analyze( ... ),
				'permission_callback' => static fn ( \WP_REST_Request $r ): bool => $r['id'] ? current_user_can( 'edit_post', (int) $r['id'] ) : current_user_can( 'edit_posts' ),
				'args'                => array(
					'id'         => array( 'type' => 'integer', 'default' => 0 ),
					'formats'    => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'default' => array() ),
					'categories' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'default' => array() ),
				) + array_fill_keys( array( 'post_title', 'excerpt', 'slug', 'keyword', 'keywords', 'title', 'description' ), $text + array( 'maxLength' => 2000 ) )
					+ array( 'content' => $text + array( 'maxLength' => 500000 ) ),
			)
		);
	}

	public static function analyze( \WP_REST_Request $request ): \WP_REST_Response {
		$data           = $request->get_params();
		$format         = $data['formats'] ? get_term( (int) $data['formats'][0], Types::FORMAT ) : null;
		$data['format'] = $format instanceof \WP_Term ? $format->slug : '';
		return new \WP_REST_Response( Analyzer::run( $data ) + array( 'links' => Analyzer::suggest_links( $data ) ) );
	}

	public static function editor_assets(): void {
		$screen = get_current_screen();
		if ( ! $screen || 'post' !== $screen->post_type ) {
			return;
		}
		wp_enqueue_script( 'pickme-studio', plugins_url( 'assets/studio.js', FILE ), array( 'wp-plugins', 'wp-editor', 'wp-element', 'wp-components', 'wp-data', 'wp-api-fetch', 'wp-blocks', 'wp-block-editor', 'wp-dom-ready' ), VERSION, true );
		wp_add_inline_script( 'pickme-studio', 'window.pickmeStudio=' . wp_json_encode( array( 'rankMath' => Meta::rank_math(), 'open' => isset( $_GET['pickme'] ) ) ) . ';', 'before' );
		wp_enqueue_style( 'pickme-studio', plugins_url( 'assets/studio.css', FILE ), array(), VERSION );
	}

	/**
	 * @param array<string, mixed> $raw Masukan formulir, sudah di-unslash.
	 * @return int|string ID draft, atau pesan kesalahan.
	 */
	public static function create( array $raw ): int|string {
		$read    = static fn ( string $key ): string => is_string( $raw[ $key ] ?? null ) ? trim( sanitize_text_field( $raw[ $key ] ) ) : '';
		$keyword = $read( 'keyword' );
		$format  = $read( 'format' );
		if ( '' === $keyword || mb_strlen( $keyword ) > 120 ) {
			return 'Isi kata kunci utama, paling panjang 120 huruf.';
		}
		if ( ! isset( Templates::formats()[ $format ] ) ) {
			return 'Pilih jenis artikel.';
		}
		$ids      = array_slice( wp_parse_id_list( (array) ( $raw['products'] ?? array() ) ), 0, 10 );
		$products = array_values( array_filter( array_map( static fn ( int $id ): ?array => $id && 'publish' === get_post_status( $id ) ? pickme_core_get_product( $id ) : null, $ids ) ) );
		if ( 'perbandingan' === $format && 1 === count( $products ) ) {
			return 'Pilih minimal dua produk untuk dibandingkan, atau kosongkan dulu.';
		}
		$pasted  = is_string( $raw['text'] ?? null ) ? trim( sanitize_textarea_field( $raw['text'] ) ) : '';
		$title   = $read( 'title' ) ?: Templates::title( $format, $keyword, $products );
		$content = '' !== $pasted ? Templates::from_text( $pasted ) : Templates::content( $format, $keyword, $products, $read( 'audience' ) );

		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'post',
					'post_status'  => 'draft',
					'post_title'   => $title,
					'post_name'    => sanitize_title( $keyword ),
					'post_content' => $content,
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return 'Draft gagal dibuat: ' . $id->get_error_message();
		}
		Meta::save( $id, array( 'keyword' => $keyword, 'keywords' => $read( 'keywords' ), 'description' => Templates::description( $format, $keyword, $products ) ) );
		wp_set_object_terms( $id, $format, Types::FORMAT );
		$category = absint( $raw['category'] ?? 0 );
		if ( $category && term_exists( $category, Types::CATEGORY ) ) {
			wp_set_object_terms( $id, array( $category ), Types::CATEGORY );
		}
		return $id;
	}
}
