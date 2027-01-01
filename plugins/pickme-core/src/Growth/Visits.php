<?php
declare(strict_types=1);

namespace PickMe\Core\Growth;

use PickMe\Core\Affiliate\Clicks;
use PickMe\Core\Support\Db;

use const PickMe\Core\FILE;
use const PickMe\Core\VERSION;

defined( 'ABSPATH' ) || exit;

/**
 * Jumlah kunjungan per saluran.
 *
 * Satu kunjungan dihitung sekali per tab browser. Tidak ada cookie, alamat IP, atau identitas yang disimpan.
 */
final class Visits {
	public static function register(): void {
		// Sebelum skrip klik, karena klik membaca saluran yang dicatat di sini.
		add_action( 'wp_enqueue_scripts', self::enqueue( ... ), 9 );
		add_action( 'rest_api_init', self::routes( ... ) );
	}

	public static function enqueue(): void {
		if ( current_user_can( 'edit_posts' ) || is_preview() ) {
			return;
		}
		wp_enqueue_script( 'pickme-visits', plugins_url( 'assets/visits.js', FILE ), array(), VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_add_inline_script( 'pickme-visits', 'window.pickmeVisits=' . wp_json_encode( array( 'url' => rest_url( 'pickme/v1/visit' ), 'home' => home_url( '/' ), 'post' => is_singular() ? get_queried_object_id() : 0 ) ) . ';', 'before' );
	}

	public static function routes(): void {
		register_rest_route(
			'pickme/v1',
			'/visit',
			array(
				'methods'             => 'POST',
				'callback'            => self::record( ... ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'source' => array( 'type' => 'string', 'required' => true, 'enum' => array_column( Channel::cases(), 'value' ) ),
					'post'   => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ),
				),
			)
		);
	}

	public static function record( \WP_REST_Request $request ): \WP_REST_Response {
		if ( ! Clicks::is_bot( (string) $request->get_header( 'user_agent' ) ) && ! Clicks::too_many( 'visit' ) ) {
			$post = (int) $request['post'];
			self::add( Channel::from( $request['source'] ), $post && 'publish' === get_post_status( $post ) ? $post : 0, 'visits' );
		}
		return new \WP_REST_Response( null, 204 );
	}

	/** @param 'visits'|'clicks' $column */
	public static function add( Channel $channel, int $post_id, string $column ): void {
		global $wpdb;
		$wpdb->query(
			$wpdb->prepare(
				'INSERT INTO %i (day, source, post_id, %i) VALUES (%s, %s, %d, 1) ON DUPLICATE KEY UPDATE %i = %i + 1',
				Db::table( 'visits_daily' ),
				$column,
				current_time( 'Y-m-d' ),
				$channel->value,
				$post_id,
				$column,
				$column
			)
		);
	}

	private static function day( int $ago ): string {
		return current_datetime()->modify( "-$ago days" )->format( 'Y-m-d' );
	}

	/** @return array<string, array{visits: int, clicks: int, before: int}> Saluran yang punya data, dari kunjungan terbanyak. */
	public static function by_channel( int $days ): array {
		global $wpdb;
		$since = self::day( $days - 1 );
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT source, SUM(IF(day >= %s, visits, 0)) AS now_visits, SUM(IF(day >= %s, clicks, 0)) AS now_clicks, SUM(IF(day < %s, visits, 0)) AS before_visits FROM %i WHERE day >= %s GROUP BY source ORDER BY now_visits DESC',
				$since,
				$since,
				$since,
				Db::table( 'visits_daily' ),
				self::day( 2 * $days - 1 )
			)
		);
		$found = array();
		foreach ( $rows ?: array() as $row ) {
			$found[ $row->source ] = array( 'visits' => (int) $row->now_visits, 'clicks' => (int) $row->now_clicks, 'before' => (int) $row->before_visits );
		}
		return $found;
	}

	/** @return array<int, int> ID halaman pertama yang dibuka ke jumlah kunjungan. */
	public static function top_pages( int $days, int $limit = 10 ): array {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT post_id, SUM(visits) AS total FROM %i WHERE day >= %s AND post_id > 0 GROUP BY post_id HAVING total > 0 ORDER BY total DESC LIMIT %d', Db::table( 'visits_daily' ), self::day( $days - 1 ), $limit ) );
		return array_map( intval( ... ), array_column( $rows ?: array(), 'total', 'post_id' ) );
	}
}
