<?php
declare(strict_types=1);

namespace PickMe\Core\Support;

defined( 'ABSPATH' ) || exit;

final class Site {
	/** Situs di komputer sendiri, belum terlihat oleh Google. */
	public static function is_local(): bool {
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		return 'production' !== wp_get_environment_type() || 'localhost' === $host || str_ends_with( $host, '.local' );
	}

	public static function is_own_url( string $url ): bool {
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		return '' === $host || strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) === $host;
	}
}
