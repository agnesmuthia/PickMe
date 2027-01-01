<?php
declare(strict_types=1);

namespace PickMe\Core\Product;

use PickMe\Core\Support\Parse;

defined( 'ABSPATH' ) || exit;

/** Isi editorial produk, disimpan sebagai post meta. */
final class Details {
	public const array TEXTS = array( 'summary', 'pick_if', 'skip_if', 'audience' );
	public const array LISTS = array( 'pros', 'cons' );

	public static function text( int $id, string $key ): string {
		return (string) get_post_meta( $id, "_pickme_$key", true );
	}

	/** @return list<mixed> */
	public static function list( int $id, string $key ): array {
		$value = get_post_meta( $id, "_pickme_$key", true );
		return is_array( $value ) ? array_values( $value ) : array();
	}

	/**
	 * Hanya kunci yang dikirim yang diubah.
	 *
	 * @param array<string, mixed> $raw Masukan mentah, sudah di-unslash.
	 */
	public static function save( int $id, array $raw ): void {
		foreach ( self::TEXTS as $key ) {
			if ( isset( $raw[ $key ] ) ) {
				self::put( $id, $key, sanitize_textarea_field( (string) $raw[ $key ] ) );
			}
		}
		foreach ( self::LISTS as $key ) {
			if ( isset( $raw[ $key ] ) ) {
				self::put( $id, $key, Parse::lines( array_map( sanitize_text_field( ... ), Parse::lines( $raw[ $key ] ) ) ) );
			}
		}
		if ( isset( $raw['facts'] ) ) {
			self::put( $id, 'facts', self::clean_facts( (array) $raw['facts'] ) );
		}
		if ( isset( $raw['alternatives'] ) ) {
			$ids = array_filter( wp_parse_id_list( $raw['alternatives'] ), static fn ( int $v ): bool => $v !== $id && Types::PRODUCT === get_post_type( $v ) );
			self::put( $id, 'alternatives', array_values( $ids ) );
		}
		foreach ( array( 'featured', 'sample' ) as $key ) {
			if ( isset( $raw[ $key ] ) ) {
				self::put( $id, $key, $raw[ $key ] ? '1' : '' );
			}
		}
	}

	/**
	 * @param array<mixed> $rows
	 * @return list<array{label: string, value: string, source_url: string, checked_at: string, status: string}>
	 */
	public static function clean_facts( array $rows ): array {
		$facts = array();
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$label = sanitize_text_field( (string) ( $row['label'] ?? '' ) );
			if ( '' === $label ) {
				continue;
			}
			$value   = sanitize_text_field( (string) ( $row['value'] ?? '' ) );
			$source  = esc_url_raw( trim( (string) ( $row['source_url'] ?? '' ) ), array( 'http', 'https' ) );
			$facts[] = array(
				'label'      => $label,
				'value'      => $value,
				'source_url' => $source,
				'checked_at' => Parse::date( $row['checked_at'] ?? '' ) ?? '',
				'status'     => FactStatus::resolve( (string) ( $row['status'] ?? '' ), $value, $source )->value,
			);
		}
		return $facts;
	}

	private static function put( int $id, string $key, mixed $value ): void {
		if ( '' === $value || array() === $value ) {
			delete_post_meta( $id, "_pickme_$key" );
			return;
		}
		// update_post_meta() membuang garis miring terbalik, jadi ditambahkan dulu.
		update_post_meta( $id, "_pickme_$key", wp_slash( $value ) );
	}
}
