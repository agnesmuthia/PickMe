<?php
declare(strict_types=1);

namespace PickMe\Core\Affiliate;

use PickMe\Core\Growth\Channel;
use PickMe\Core\Growth\Visits;
use PickMe\Core\Product\Offers;
use PickMe\Core\Support\Db;

use const PickMe\Core\FILE;
use const PickMe\Core\VERSION;

defined( 'ABSPATH' ) || exit;

/**
 * Pencatatan klik tombol produk.
 *
 * Pembaca langsung menuju tautan asli. Alamat IP dan identitas pembaca tidak disimpan.
 */
final class Clicks {
	public const string CRON = 'pickme_core_daily';
	private const int KEEP_DAYS  = 180;
	private const int PER_MINUTE = 20;

	public static function register(): void {
		add_action( 'wp_enqueue_scripts', self::enqueue( ... ) );
		add_action( 'rest_api_init', self::routes( ... ) );
		add_action( self::CRON, self::prune( ... ) );
	}

	public static function enqueue(): void {
		// Klik pengelola sendiri tidak dihitung.
		if ( current_user_can( 'edit_posts' ) ) {
			return;
		}
		wp_enqueue_script( 'pickme-clicks', plugins_url( 'assets/clicks.js', FILE ), array(), VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_add_inline_script( 'pickme-clicks', 'window.pickmeClicks=' . wp_json_encode( array( 'url' => rest_url( 'pickme/v1/click' ) ) ) . ';', 'before' );
	}

	public static function routes(): void {
		$number = array(
			'type'    => 'integer',
			'minimum' => 0,
			'default' => 0,
		);
		register_rest_route(
			'pickme/v1',
			'/click',
			array(
				'methods'             => 'POST',
				'callback'            => self::record( ... ),
				// Terbuka untuk pengunjung. Hanya penawaran yang benar-benar ada yang diterima.
				'permission_callback' => '__return_true',
				'args'                => array(
					'offer'     => array(
						'type'     => 'integer',
						'minimum'  => 1,
						'required' => true,
					),
					'post'      => $number,
					'source'    => array( 'type' => 'string', 'default' => '' ),
					'placement' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => static fn ( $v ): string => mb_substr( sanitize_key( (string) $v ), 0, 40 ),
					),
				),
			)
		);
	}

	public static function record( \WP_REST_Request $request ): \WP_REST_Response {
		$done  = new \WP_REST_Response( null, 204 );
		$agent = (string) $request->get_header( 'user_agent' );
		if ( self::is_bot( $agent ) || self::too_many( 'click' ) ) {
			return $done;
		}
		$offer = Offers::find( (int) $request['offer'] );
		if ( ! $offer || 'publish' !== get_post_status( $offer['product_id'] ) ) {
			return $done;
		}
		$post_id = (int) $request['post'];
		if ( $post_id && 'publish' !== get_post_status( $post_id ) ) {
			$post_id = 0;
		}
		self::store( $offer['id'], $offer['product_id'], $post_id, (string) $request['placement'], preg_match( '/mobile|android|iphone/i', $agent ) ? 'mobile' : 'desktop' );
		Visits::add( Channel::tryFrom( (string) $request['source'] ) ?? Channel::Direct, $post_id ?: $offer['product_id'], 'clicks' );
		return $done;
	}

	private static function store( int $offer_id, int $product_id, int $post_id, string $placement, string $device ): void {
		global $wpdb;
		$wpdb->insert(
			Db::table( 'clicks' ),
			array(
				'offer_id'   => $offer_id,
				'product_id' => $product_id,
				'post_id'    => $post_id,
				'placement'  => $placement,
				'device'     => $device,
				'clicked_at' => current_time( 'mysql' ),
			)
		);
		$wpdb->query(
			$wpdb->prepare(
				'INSERT INTO %i (day, product_id, post_id, clicks) VALUES (%s, %d, %d, 1) ON DUPLICATE KEY UPDATE clicks = clicks + 1',
				Db::table( 'clicks_daily' ),
				current_time( 'Y-m-d' ),
				$product_id,
				$post_id
			)
		);
	}

	public static function is_bot( string $agent ): bool {
		return '' === $agent || 1 === preg_match( '/bot|crawl|spider|slurp|preview|headless|lighthouse/i', $agent );
	}

	/** Pembatas sederhana. Alamat IP hanya menjadi sidik acak yang hilang dalam satu menit. */
	public static function too_many( string $kind ): bool {
		$key   = "pickme_rate_{$kind}_" . substr( hash_hmac( 'sha256', (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) . gmdate( 'YmdHi' ), wp_salt( 'nonce' ) ), 0, 24 );
		$count = (int) get_transient( $key );
		set_transient( $key, $count + 1, MINUTE_IN_SECONDS );
		return $count >= self::PER_MINUTE;
	}

	/** Rincian lama dihapus. Ringkasan harian tetap disimpan. */
	public static function prune(): void {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE clicked_at < %s', Db::table( 'clicks' ), self::day( self::KEEP_DAYS ) ) );
	}

	private static function day( int $days_ago ): string {
		return current_datetime()->modify( "-$days_ago days" )->format( 'Y-m-d' );
	}

	/** @return list<int> */
	public static function popular( string $column, string $post_type, int $limit ): array {
		global $wpdb;
		return array_map(
			intval( ... ),
			$wpdb->get_col(
				$wpdb->prepare(
					"SELECT c.%i FROM %i c JOIN {$wpdb->posts} p ON p.ID = c.%i WHERE c.day >= %s AND p.post_type = %s AND p.post_status = 'publish' GROUP BY c.%i ORDER BY SUM(c.clicks) DESC, c.%i DESC LIMIT %d",
					$column,
					Db::table( 'clicks_daily' ),
					$column,
					self::day( 30 ),
					$post_type,
					$column,
					$column,
					max( 1, $limit )
				)
			)
		);
	}

	public static function total( int $days ): int {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT SUM(clicks) FROM %i WHERE day >= %s', Db::table( 'clicks_daily' ), self::day( $days - 1 ) ) );
	}

	/** @return array<int, int> ID konten ke jumlah klik. */
	public static function ranking( string $column, int $days, int $limit = 10 ): array {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT %i AS id, SUM(clicks) AS total FROM %i WHERE day >= %s GROUP BY %i ORDER BY total DESC LIMIT %d', $column, Db::table( 'clicks_daily' ), self::day( $days - 1 ), $column, $limit ) );
		return array_map( intval( ... ), array_column( $rows ?: array(), 'total', 'id' ) );
	}
}
