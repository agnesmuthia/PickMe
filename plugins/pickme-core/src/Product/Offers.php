<?php
declare(strict_types=1);

namespace PickMe\Core\Product;

use PickMe\Core\Support\Db;
use PickMe\Core\Support\Parse;
use PickMe\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

/** Penawaran toko untuk setiap produk: harga, komisi, dan tautan afiliasi. */
final class Offers {
	/** @return list<array<string, mixed>> Penawaran utama berada di urutan pertama. */
	public static function for_product( int $product_id ): array {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE product_id = %d ORDER BY is_primary DESC, id ASC', Db::table( 'offers' ), $product_id ), ARRAY_A );
		return array_map( self::cast( ... ), $rows ?: array() );
	}

	/** @return array<string, mixed>|null */
	public static function find( int $id ): ?array {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', Db::table( 'offers' ), $id ), ARRAY_A );
		return $row ? self::cast( $row ) : null;
	}

	/**
	 * @param array<string, mixed> $raw Masukan mentah, sudah di-unslash.
	 * @return array{data: array<string, mixed>, errors: list<string>}
	 */
	public static function clean( array $raw ): array {
		$errors = array();
		$read   = static function ( string $key, string $label, callable $parse ) use ( $raw, &$errors ): mixed {
			$value = trim( (string) ( $raw[ $key ] ?? '' ) );
			if ( '' === $value ) {
				return null;
			}
			$parsed = $parse( $value );
			if ( null === $parsed ) {
				$errors[] = sprintf( '%s "%s" tidak dikenali, jadi dikosongkan.', $label, $value );
			}
			return $parsed;
		};

		$price   = $read( 'price', 'Harga', Parse::integer( ... ) );
		$checked = $read( 'price_checked', 'Tanggal cek harga', Parse::date( ... ) );
		if ( null !== $price && null === $checked ) {
			$errors[] = 'Harga disimpan tetapi belum tampil di situs, karena tanggal ceknya kosong.';
		}
		$url = trim( (string) ( $raw['url'] ?? '' ) );
		if ( '' !== $url && ! self::is_allowed_url( $url ) ) {
			$errors[] = 'Tautan afiliasi harus https dan berasal dari Shopee, jadi tautan itu tidak disimpan.';
			$url      = '';
		}
		$type = StoreType::guess( (string) ( $raw['store_type'] ?? '' ) );

		return array(
			'data'   => array(
				'store_name'     => mb_substr( sanitize_text_field( (string) ( $raw['store_name'] ?? '' ) ), 0, 190 ),
				'store_type'     => $type->value ?? '',
				'price'          => $price,
				'price_checked'  => $checked,
				'rating'         => $read( 'rating', 'Rating', static fn ( $v ) => Parse::decimal( $v, 5 ) ),
				'review_count'   => $read( 'review_count', 'Jumlah ulasan', Parse::integer( ... ) ),
				'base_rate'      => $read( 'base_rate', 'Komisi dasar', static fn ( $v ) => Parse::decimal( $v, 100 ) ),
				'xtra_rate'      => $read( 'xtra_rate', 'Komisi XTRA', static fn ( $v ) => Parse::decimal( $v, 100 ) ),
				'commission_cap' => $read( 'commission_cap', 'Batas komisi', Parse::integer( ... ) ),
				'url'            => esc_url_raw( $url, array( 'https' ) ),
				'source_url'     => esc_url_raw( trim( (string) ( $raw['source_url'] ?? '' ) ), array( 'http', 'https' ) ),
			),
			'errors' => $errors,
		);
	}

	/** Baris tanpa isi sama sekali tidak perlu disimpan. */
	public static function is_blank( array $data ): bool {
		return array() === array_filter( $data, static fn ( $v ): bool => null !== $v && '' !== $v );
	}

	/** @param array<string, mixed> $data */
	public static function save( int $product_id, array $data, int $id = 0 ): int {
		global $wpdb;
		$data['product_id'] = $product_id;
		$data['updated_at'] = current_time( 'mysql', true );
		if ( $id ) {
			// product_id ikut di WHERE agar penawaran produk lain tidak bisa diubah.
			$wpdb->update( Db::table( 'offers' ), $data, array( 'id' => $id, 'product_id' => $product_id ) );
			return $id;
		}
		$wpdb->insert( Db::table( 'offers' ), $data );
		return (int) $wpdb->insert_id;
	}

	public static function delete( int $product_id, int $id ): void {
		global $wpdb;
		$wpdb->delete( Db::table( 'offers' ), array( 'id' => $id, 'product_id' => $product_id ), '%d' );
	}

	public static function delete_for_product( int $product_id ): void {
		global $wpdb;
		$wpdb->delete( Db::table( 'offers' ), array( 'product_id' => $product_id ), '%d' );
	}

	public static function set_primary( int $product_id, int $id ): void {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET is_primary = (id = %d) WHERE product_id = %d', Db::table( 'offers' ), $id, $product_id ) );
	}

	/** Syarat program melarang tautan ke platform belanja lain. */
	public static function is_allowed_url( string $url ): bool {
		$parts = wp_parse_url( $url );
		$host  = strtolower( (string) ( $parts['host'] ?? '' ) );
		if ( 'https' !== strtolower( (string) ( $parts['scheme'] ?? '' ) ) || '' === $host || isset( $parts['user'] ) ) {
			return false;
		}
		/** @var list<string> $allowed */
		$allowed = (array) apply_filters( 'pickme_core_allowed_hosts', array( 'shopee.co.id', 'shope.ee' ) );
		foreach ( $allowed as $domain ) {
			if ( $host === $domain || str_ends_with( $host, '.' . $domain ) ) {
				return true;
			}
		}
		return false;
	}

	public static function is_stale( ?string $checked ): bool {
		if ( null === $checked ) {
			return true;
		}
		$limit = current_datetime()->modify( '-' . (int) Settings::get( 'stale_days' ) . ' days' )->format( 'Y-m-d' );
		return $checked < $limit;
	}

	/** @param array<string, mixed> $row @return array<string, mixed> */
	private static function cast( array $row ): array {
		foreach ( array( 'id', 'product_id', 'price', 'review_count', 'commission_cap' ) as $key ) {
			$row[ $key ] = null === $row[ $key ] ? null : (int) $row[ $key ];
		}
		foreach ( array( 'rating', 'base_rate', 'xtra_rate' ) as $key ) {
			$row[ $key ] = null === $row[ $key ] ? null : (float) $row[ $key ];
		}
		$row['is_primary'] = (bool) $row['is_primary'];
		return $row;
	}
}
