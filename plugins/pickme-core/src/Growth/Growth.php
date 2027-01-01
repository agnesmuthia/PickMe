<?php
declare(strict_types=1);

namespace PickMe\Core\Growth;

defined( 'ABSPATH' ) || exit;

/** Pengaturan alat Tumbuhkan pengunjung. */
final class Growth {
	public const string OPTION = 'pickme_core_growth';

	private const array DEFAULTS = array(
		'start'       => '',
		'done'        => array(),
		'share'       => true,
		'indexnow'    => false,
		'key'         => '',
		'list_url'    => '',
		'list_field'  => 'email',
		'search_done' => false,
	);

	public static function get( string $key ): mixed {
		$saved = get_option( self::OPTION, array() );
		return ( is_array( $saved ) ? $saved : array() )[ $key ] ?? self::DEFAULTS[ $key ];
	}

	/** @param array<string, mixed> $values */
	public static function set( array $values ): void {
		$saved = get_option( self::OPTION, array() );
		update_option( self::OPTION, array_intersect_key( $values, self::DEFAULTS ) + ( is_array( $saved ) ? $saved : array() ) );
	}

	public static function register(): void {
		Visits::register();
		Share::register();
		IndexNow::register();
		add_filter( 'render_block_data', self::newsletter( ... ) );
		add_filter( 'render_block_pickme-theme/related', self::after_article( ... ) );
	}

	/** Alamat formulir dari layanan email diisikan ke blok newsletter milik theme. */
	private static function newsletter( array $block ): array {
		if ( 'pickme-theme/newsletter' === ( $block['blockName'] ?? '' ) && empty( $block['attrs']['action'] ) && '' !== self::get( 'list_url' ) ) {
			$block['attrs']['action'] = self::get( 'list_url' );
			$block['attrs']['kolom']  = self::get( 'list_field' );
		}
		return $block;
	}

	private static function after_article( string $html ): string {
		return '' !== self::get( 'list_url' ) && is_singular( 'post' ) ? $html . render_block( array( 'blockName' => 'pickme-theme/newsletter', 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ) ) : $html;
	}
}
