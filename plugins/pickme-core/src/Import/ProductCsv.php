<?php
declare(strict_types=1);

namespace PickMe\Core\Import;

use PickMe\Core\Product\Details;
use PickMe\Core\Product\Offers;
use PickMe\Core\Product\Types;
use PickMe\Core\Support\Parse;

defined( 'ABSPATH' ) || exit;

/** Impor produk dari CSV. Produk baru selalu menjadi draft agar diperiksa dulu. */
final class ProductCsv {
	public const array COLUMNS = array( 'nama', 'merek', 'kategori', 'subkategori', 'ringkasan', 'pilih_kalau', 'lewati_kalau', 'cocok_untuk', 'kelebihan', 'kekurangan', 'kebutuhan', 'spesifikasi', 'sumber_spesifikasi', 'harga', 'tanggal_cek', 'rating', 'jumlah_ulasan', 'nama_toko', 'jenis_toko', 'komisi_dasar', 'komisi_xtra', 'batas_komisi', 'tautan_afiliasi' );

	public const int MAX_ROWS  = 500;
	public const int MAX_BYTES = 2 * MB_IN_BYTES;

	private const array OFFER_MAP = array(
		'harga'           => 'price',
		'tanggal_cek'     => 'price_checked',
		'rating'          => 'rating',
		'jumlah_ulasan'   => 'review_count',
		'nama_toko'       => 'store_name',
		'jenis_toko'      => 'store_type',
		'komisi_dasar'    => 'base_rate',
		'komisi_xtra'     => 'xtra_rate',
		'batas_komisi'    => 'commission_cap',
		'tautan_afiliasi' => 'url',
	);

	private const array DETAIL_MAP = array(
		'ringkasan'    => 'summary',
		'pilih_kalau'  => 'pick_if',
		'lewati_kalau' => 'skip_if',
		'cocok_untuk'  => 'audience',
	);

	/** @return array{rows: list<array<string, string>>, error: string} */
	public static function parse( string $text ): array {
		$text = preg_replace( '/^\xEF\xBB\xBF/', '', $text );
		if ( ! mb_check_encoding( $text, 'UTF-8' ) ) {
			return array( 'rows' => array(), 'error' => 'Simpan ulang file sebagai CSV UTF-8, lalu coba lagi.' );
		}
		$first     = strtok( $text, "\r\n" ) ?: '';
		$separator = substr_count( $first, ';' ) > substr_count( $first, ',' ) ? ';' : ',';
		$stream    = fopen( 'php://temp', 'r+' );
		fwrite( $stream, $text );
		rewind( $stream );
		$header = array_map( static fn ( $v ): string => str_replace( ' ', '_', strtolower( trim( (string) $v ) ) ), fgetcsv( $stream, null, $separator, '"', '' ) ?: array() );
		if ( ! in_array( 'nama', $header, true ) ) {
			return array( 'rows' => array(), 'error' => 'Kolom "nama" tidak ditemukan. Gunakan contoh CSV yang tersedia.' );
		}
		$rows = array();
		while ( false !== ( $cells = fgetcsv( $stream, null, $separator, '"', '' ) ) ) {
			$row = array();
			foreach ( $header as $i => $key ) {
				$row[ $key ] = trim( (string) ( $cells[ $i ] ?? '' ) );
			}
			if ( '' === implode( '', $row ) ) {
				continue;
			}
			if ( count( $rows ) >= self::MAX_ROWS ) {
				return array( 'rows' => array(), 'error' => sprintf( 'File berisi lebih dari %d produk. Bagi menjadi beberapa file.', self::MAX_ROWS ) );
			}
			$rows[] = $row;
		}
		return array( 'rows' => $rows, 'error' => '' );
	}

	/**
	 * @param list<array<string, string>> $rows
	 * @return array{created: int, updated: int, skipped: int, messages: list<string>}
	 */
	public static function import( array $rows, bool $update ): array {
		$report = array( 'created' => 0, 'updated' => 0, 'skipped' => 0, 'messages' => array() );
		foreach ( $rows as $i => $row ) {
			$line = 'Baris ' . ( $i + 2 ) . ': ';
			$name = sanitize_text_field( $row['nama'] ?? '' );
			if ( '' === $name ) {
				++$report['skipped'];
				$report['messages'][] = $line . 'nama kosong, dilewati.';
				continue;
			}
			$id = self::find( $name );
			if ( $id && ! $update ) {
				++$report['skipped'];
				$report['messages'][] = $line . $name . ' sudah ada, dilewati.';
				continue;
			}
			$is_new = ! $id;
			if ( $is_new ) {
				$id = wp_insert_post( wp_slash( array( 'post_type' => Types::PRODUCT, 'post_status' => 'draft', 'post_title' => $name ) ) );
			}
			if ( ! $id || is_wp_error( $id ) ) {
				++$report['skipped'];
				$report['messages'][] = $line . $name . ' gagal disimpan.';
				continue;
			}
			foreach ( self::fill( $id, $row ) as $message ) {
				$report['messages'][] = $line . $message;
			}
			++$report[ $is_new ? 'created' : 'updated' ];
		}
		return $report;
	}

	private static function find( string $name ): int {
		$found = get_posts( array( 'post_type' => Types::PRODUCT, 'post_status' => array( 'publish', 'draft', 'pending', 'future', 'private' ), 'title' => wp_slash( $name ), 'fields' => 'ids', 'numberposts' => 1 ) );
		return $found[0] ?? 0;
	}

	/**
	 * Kolom kosong tidak menghapus data lama.
	 *
	 * @param array<string, string> $row
	 * @return list<string>
	 */
	private static function fill( int $id, array $row ): array {
		$get      = static fn ( string $key ): string => $row[ $key ] ?? '';
		$messages = array();

		$details = array();
		foreach ( self::DETAIL_MAP as $column => $key ) {
			if ( '' !== $get( $column ) ) {
				$details[ $key ] = $get( $column );
			}
		}
		foreach ( array( 'kelebihan' => 'pros', 'kekurangan' => 'cons' ) as $column => $key ) {
			if ( '' !== $get( $column ) ) {
				$details[ $key ] = Parse::lines( $get( $column ), '|' );
			}
		}
		if ( '' !== $get( 'spesifikasi' ) ) {
			$details['facts'] = array_map(
				static function ( string $pair ) use ( $get ): array {
					[ $label, $value ] = array_pad( array_map( trim( ... ), explode( '=', $pair, 2 ) ), 2, '' );
					// Data impor selalu perlu ditinjau manusia.
					return array( 'label' => $label, 'value' => $value, 'source_url' => $get( 'sumber_spesifikasi' ), 'checked_at' => $get( 'tanggal_cek' ), 'status' => 'review' );
				},
				Parse::lines( $get( 'spesifikasi' ), '|' )
			);
		}
		Details::save( $id, $details );

		if ( '' !== $get( 'merek' ) ) {
			wp_set_object_terms( $id, $get( 'merek' ), Types::BRAND );
		}
		if ( '' !== $get( 'kebutuhan' ) ) {
			$needs = array_map( static fn ( string $name ): int => Types::ensure_term( sanitize_text_field( $name ), 0, Types::NEED ), Parse::lines( $get( 'kebutuhan' ), '|' ) );
			wp_set_object_terms( $id, array_values( array_filter( $needs ) ), Types::NEED );
		}
		if ( '' !== $get( 'kategori' ) ) {
			$parent = term_exists( $get( 'kategori' ), Types::CATEGORY, 0 );
			if ( ! $parent ) {
				$messages[] = sprintf( 'kategori "%s" belum ada, jadi tidak diisi.', $get( 'kategori' ) );
			} else {
				$terms = array( (int) $parent['term_id'] );
				if ( '' !== $get( 'subkategori' ) ) {
					$child = term_exists( $get( 'subkategori' ), Types::CATEGORY, $terms[0] );
					if ( $child ) {
						$terms = array( (int) $child['term_id'] );
					} else {
						$messages[] = sprintf( 'subkategori "%s" belum ada di kategori itu, jadi dipakai kategori induknya.', $get( 'subkategori' ) );
					}
				}
				wp_set_object_terms( $id, $terms, Types::CATEGORY );
			}
		}

		$raw = array();
		foreach ( self::OFFER_MAP as $column => $key ) {
			if ( '' !== $get( $column ) ) {
				$raw[ $key ] = $get( $column );
			}
		}
		if ( $raw ) {
			[ 'data' => $data, 'errors' => $errors ] = Offers::clean( $raw );
			$data    = array_filter( $data, static fn ( $v ): bool => null !== $v && '' !== $v );
			$current = Offers::for_product( $id )[0]['id'] ?? 0;
			if ( $data ) {
				$saved = Offers::save( $id, $data + ( $current ? array() : array( 'url' => '', 'source_url' => '' ) ), $current );
				if ( ! $current ) {
					Offers::set_primary( $id, $saved );
				}
			}
			$messages = array( ...$messages, ...$errors );
		}
		return $messages;
	}

	public static function template(): string {
		return "\xEF\xBB\xBF" . implode( ';', self::COLUMNS ) . "\r\n";
	}
}
