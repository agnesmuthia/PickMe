<?php
declare(strict_types=1);

namespace PickMe\Core\Growth;

use PickMe\Core\Product\Types;
use PickMe\Core\Support\Site;

defined( 'ABSPATH' ) || exit;

/** Memberi tahu Bing dan mesin pencari lain yang memakai IndexNow saat halaman terbit atau berubah. Google tidak memakainya. */
final class IndexNow {
	private const string CRON  = 'pickme_core_indexnow';
	private const string QUEUE = 'pickme_core_indexnow_queue';
	public const string LOG    = 'pickme_core_indexnow_log';

	public static function register(): void {
		add_action( 'init', self::serve_key( ... ), 1 );
		add_action( 'wp_after_insert_post', self::collect( ... ), 10, 4 );
		add_action( self::CRON, self::send( ... ) );
	}

	/** Alasan pemberitahuan tidak berjalan, atau teks kosong bila siap. */
	public static function blocked(): string {
		$modules = get_option( 'rank_math_modules', array() );
		return match ( true ) {
			Site::is_local()                                              => 'Situs masih di komputermu. Pemberitahuan mulai berjalan setelah situs tayang.',
			! get_option( 'blog_public' )                                 => 'WordPress sedang meminta mesin pencari tidak mengindeks situs ini. Matikan di Settings, Reading.',
			defined( 'RANK_MATH_VERSION' ) && is_array( $modules ) && in_array( 'instant-indexing', $modules, true ) => 'Rank Math sudah mengirim pemberitahuan ini, jadi PickMe berhenti supaya tidak ganda.',
			default                                                       => '',
		};
	}

	public static function key(): string {
		$key = (string) Growth::get( 'key' );
		if ( '' === $key ) {
			$key = bin2hex( random_bytes( 16 ) );
			Growth::set( array( 'key' => $key ) );
		}
		return $key;
	}

	/** File kunci dilayani langsung, di dalam folder situs, sehingga cakupannya hanya PickMe dan bukan situs utama. */
	private static function serve_key(): void {
		if ( ! Growth::get( 'indexnow' ) ) {
			return;
		}
		$key = (string) Growth::get( 'key' );
		if ( '' !== $key && wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ) === wp_parse_url( home_url( "/$key.txt" ), PHP_URL_PATH ) ) {
			header( 'Content-Type: text/plain; charset=utf-8' );
			header( 'X-Robots-Tag: noindex' );
			echo esc_html( $key );
			exit;
		}
	}

	private static function collect( int $id, \WP_Post $post, bool $update, ?\WP_Post $before ): void {
		if (
			! Growth::get( 'indexnow' ) || '' !== self::blocked()
			|| ! in_array( $post->post_type, array( 'post', 'page', Types::PRODUCT ), true )
			|| 'publish' !== $post->post_status || '' !== $post->post_password
			|| get_post_meta( $id, '_pickme_sample', true )
		) {
			return;
		}
		$queue   = (array) get_option( self::QUEUE, array() );
		$queue[] = (string) get_permalink( $post );
		update_option( self::QUEUE, array_slice( array_values( array_unique( $queue ) ), -500 ), false );
		// Ditunda sepuluh menit, supaya beberapa kali simpan menjadi satu pemberitahuan.
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_single_event( time() + 10 * MINUTE_IN_SECONDS, self::CRON );
		}
	}

	public static function send(): void {
		$urls = (array) get_option( self::QUEUE, array() );
		if ( ! $urls || ! Growth::get( 'indexnow' ) || '' !== self::blocked() ) {
			return;
		}
		$response = wp_remote_post(
			'https://api.indexnow.org/indexnow',
			array(
				'timeout'    => 15,
				'user-agent' => 'PickMe',
				'headers'    => array( 'Content-Type' => 'application/json; charset=utf-8' ),
				'body'       => wp_json_encode( array( 'host' => wp_parse_url( home_url(), PHP_URL_HOST ), 'key' => self::key(), 'keyLocation' => home_url( '/' . self::key() . '.txt' ), 'urlList' => array_values( $urls ) ), JSON_UNESCAPED_SLASHES ),
			)
		);
		$code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
		if ( in_array( $code, array( 200, 202 ), true ) ) {
			delete_option( self::QUEUE );
		}
		update_option( self::LOG, array_slice( array( array( 'at' => time(), 'code' => $code, 'count' => count( $urls ) ), ...(array) get_option( self::LOG, array() ) ), 0, 10 ), false );
	}

	public static function explain( int $code ): string {
		return match ( $code ) {
			200     => 'Diterima',
			202     => 'Diterima, kunci sedang diperiksa',
			403     => 'Ditolak, kunci tidak terbaca',
			422     => 'Ditolak, alamat tidak cocok dengan situs',
			429     => 'Terlalu sering, dicoba lagi saat ada perubahan berikutnya',
			0       => 'Gagal terhubung, dicoba lagi saat ada perubahan berikutnya',
			default => "Ditolak (kode $code)",
		};
	}
}
