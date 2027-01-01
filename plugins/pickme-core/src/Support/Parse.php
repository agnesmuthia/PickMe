<?php
declare(strict_types=1);

namespace PickMe\Core\Support;

/** Mengubah tulisan manusia menjadi angka dan tanggal. Nilai yang meragukan menjadi null, tidak ditebak. */
final class Parse {
	/** "Rp1.250.000", "1,250,000", dan "1250000" menjadi 1250000. */
	public static function integer( mixed $value ): ?int {
		if ( is_int( $value ) ) {
			return $value >= 0 ? $value : null;
		}
		$text = preg_replace( '/^rp\.?\s*|\s+/i', '', trim( (string) $value ) );
		if ( preg_match( '/^(\d{1,3}(?:([.,])\d{3})(?:\2\d{3})*)(?:(?!\2)[.,]\d{1,2})?$/', $text, $m ) ) {
			return (int) preg_replace( '/\D/', '', $m[1] );
		}
		return preg_match( '/^(\d{1,15})(?:[.,]0{1,2})?$/', $text, $m ) ? (int) $m[1] : null;
	}

	/** "4,8", "4.8", dan "12%" menjadi pecahan dalam rentang yang diizinkan. */
	public static function decimal( mixed $value, float $max ): ?float {
		$text = str_replace( array( ',', '%', ' ' ), array( '.', '', '' ), trim( (string) $value ) );
		if ( ! preg_match( '/^\d+(\.\d+)?$/', $text ) ) {
			return null;
		}
		$number = (float) $text;
		return $number <= $max ? $number : null;
	}

	/** Menerima 2027-01-31, 31/01/2027, dan 31-01-2027. Tanggal di masa depan ditolak. */
	public static function date( mixed $value, ?string $today = null ): ?string {
		$text = trim( (string) $value );
		if ( preg_match( '#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$#', $text, $m ) ) {
			$text = sprintf( '%04d-%02d-%02d', $m[3], $m[2], $m[1] );
		}
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $text, $m ) || ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
			return null;
		}
		return $text <= ( $today ?? current_time( 'Y-m-d' ) ) ? $text : null;
	}

	/** @return list<string> */
	public static function lines( mixed $value, string $separator = "\n" ): array {
		$items = is_array( $value ) ? $value : explode( $separator, str_replace( "\r", '', (string) $value ) );
		return array_values( array_filter( array_map( static fn ( $v ): string => trim( (string) $v ), $items ), static fn ( string $v ): bool => '' !== $v ) );
	}
}
