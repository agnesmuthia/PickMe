<?php
declare(strict_types=1);

namespace PickMe\Core\Support;

defined( 'ABSPATH' ) || exit;

final class Settings {
	public const string OPTION = 'pickme_core_settings';

	public const array DEFAULTS = array(
		'disclosure'  => 'Halaman ini memuat tautan afiliasi. Kami dapat menerima komisi bila kamu membeli lewat tautan tersebut, tanpa biaya tambahan untukmu.',
		'default_cap' => 10000,
		'stale_days'  => 14,
		'monitor'     => true,
		'delete_data' => false,
	);

	public static function get( string $key ): mixed {
		$saved = get_option( self::OPTION, array() );
		return ( is_array( $saved ) ? $saved : array() )[ $key ] ?? self::DEFAULTS[ $key ];
	}

	public static function set( string $key, mixed $value ): void {
		$saved = get_option( self::OPTION, array() );
		update_option( self::OPTION, array( $key => $value ) + ( is_array( $saved ) ? $saved : array() ) );
	}

	/** @param array<string, mixed> $raw */
	public static function save( array $raw ): void {
		$text = sanitize_textarea_field( (string) ( $raw['disclosure'] ?? '' ) );
		update_option(
			self::OPTION,
			array(
				'disclosure'  => '' !== $text ? $text : self::DEFAULTS['disclosure'],
				'default_cap' => Parse::integer( $raw['default_cap'] ?? null ) ?? self::DEFAULTS['default_cap'],
				'stale_days'  => max( 1, min( 365, (int) ( $raw['stale_days'] ?? self::DEFAULTS['stale_days'] ) ) ),
				'monitor'     => ! empty( $raw['monitor'] ),
				'delete_data' => ! empty( $raw['delete_data'] ),
			)
		);
	}
}
