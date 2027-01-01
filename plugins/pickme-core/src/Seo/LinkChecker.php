<?php
declare(strict_types=1);

namespace PickMe\Core\Seo;

use PickMe\Core\Product\Offers;
use PickMe\Core\Support\Site;

defined( 'ABSPATH' ) || exit;

/**
 * Memeriksa tautan di artikel.
 *
 * Tautan afiliasi tidak pernah dibuka otomatis, karena kunjungannya bisa dihitung sebagai klik sendiri.
 */
final class LinkChecker {
	public const string OPTION       = 'pickme_core_links';
	private const int MAX_REQUESTS   = 40;
	private const int MAX_SECONDS    = 20;
	private const int RECHECK_DAYS   = 6;

	/**
	 * @param array<string, int> $urls Alamat ke ID artikel yang memuatnya.
	 * @return array{broken: array<string, string>, checked: int, waiting: int, skipped: int}
	 */
	public static function run( array $urls ): array {
		$saved   = get_option( self::OPTION, array() );
		$saved   = is_array( $saved ) ? $saved : array();
		$state   = array_intersect_key( $saved, $urls );
		$start   = microtime( true );
		$sent    = 0;
		$skipped = 0;
		$waiting = 0;

		// Yang belum pernah diperiksa, lalu yang paling lama.
		uksort( $urls, static fn ( string $a, string $b ): int => ( $state[ $a ]['at'] ?? 0 ) <=> ( $state[ $b ]['at'] ?? 0 ) );
		foreach ( array_keys( $urls ) as $url ) {
			if ( Offers::is_allowed_url( $url ) ) {
				++$skipped;
				unset( $state[ $url ] );
				continue;
			}
			$old = $state[ $url ] ?? null;
			if ( $old && 'ok' === $old['result'] && time() - $old['at'] < self::RECHECK_DAYS * DAY_IN_SECONDS ) {
				continue;
			}
			if ( Site::is_own_url( $url ) && self::is_own_content( $url ) ) {
				$state[ $url ] = array( 'result' => 'ok', 'at' => time(), 'fails' => 0 );
				continue;
			}
			if ( $sent >= self::MAX_REQUESTS || microtime( true ) - $start > self::MAX_SECONDS ) {
				++$waiting;
				continue;
			}
			++$sent;
			$result        = self::request( $url );
			$fails         = 'error' === $result ? (int) ( $old['fails'] ?? 0 ) + 1 : 0;
			$state[ $url ] = array( 'result' => $result, 'at' => time(), 'fails' => $fails );
		}
		update_option( self::OPTION, $state, false );

		$broken = array();
		foreach ( $state as $url => $item ) {
			if ( 'gone' === $item['result'] ) {
				$broken[ $url ] = 'Halaman tidak ditemukan';
			} elseif ( $item['fails'] >= 2 && ! Site::is_own_url( $url ) ) {
				$broken[ $url ] = 'Situs tidak bisa dibuka dalam dua pemeriksaan terakhir';
			}
		}
		return array( 'broken' => $broken, 'checked' => count( $state ), 'waiting' => $waiting, 'skipped' => $skipped );
	}

	private static function is_own_content( string $url ): bool {
		$id = url_to_postid( $url );
		return $id && 'publish' === get_post_status( $id );
	}

	/** "gone" hanya untuk 404 dan 410. Situs yang menolak robot tidak dianggap rusak. */
	private static function request( string $url ): string {
		$args = array( 'timeout' => 5, 'redirection' => 5, 'user-agent' => 'Mozilla/5.0 (compatible; LinkCheck/1.0)', 'limit_response_size' => 10240 );
		$code = 0;
		foreach ( array( 'HEAD', 'GET' ) as $method ) {
			$response = wp_safe_remote_request( $url, $args + array( 'method' => $method ) );
			if ( is_wp_error( $response ) ) {
				return 'error';
			}
			$code = (int) wp_remote_retrieve_response_code( $response );
			if ( $code < 400 ) {
				return 'ok';
			}
		}
		return in_array( $code, array( 404, 410 ), true ) ? 'gone' : 'unknown';
	}
}
