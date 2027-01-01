<?php
declare(strict_types=1);

namespace PickMe\Core\Support;

defined( 'ABSPATH' ) || exit;

/** Nama dan susunan tabel khusus. */
final class Db {
	private const string VERSION = '2';
	private const string OPTION  = 'pickme_core_db';

	public const array TABLES = array( 'offers', 'clicks', 'clicks_daily', 'visits_daily', 'post_products' );

	public static function table( string $name ): string {
		global $wpdb;
		return $wpdb->prefix . 'pickme_' . $name;
	}

	public static function maybe_upgrade(): void {
		if ( get_option( self::OPTION ) !== self::VERSION ) {
			self::install();
		}
	}

	public static function install(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();

		// dbDelta menuntut format ini: satu kolom per baris dan dua spasi setelah PRIMARY KEY.
		dbDelta(
			array(
				'CREATE TABLE ' . self::table( 'offers' ) . " (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
product_id bigint(20) unsigned NOT NULL,
store_name varchar(190) NOT NULL DEFAULT '',
store_type varchar(20) NOT NULL DEFAULT '',
price bigint(20) unsigned DEFAULT NULL,
price_checked date DEFAULT NULL,
rating decimal(2,1) DEFAULT NULL,
review_count int(10) unsigned DEFAULT NULL,
base_rate decimal(5,2) DEFAULT NULL,
xtra_rate decimal(5,2) DEFAULT NULL,
commission_cap int(10) unsigned DEFAULT NULL,
url text NOT NULL,
source_url text NOT NULL,
is_primary tinyint(1) NOT NULL DEFAULT 0,
updated_at datetime NOT NULL,
PRIMARY KEY  (id),
KEY product_id (product_id),
KEY price_checked (price_checked)
) $charset;",
				'CREATE TABLE ' . self::table( 'clicks' ) . " (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
offer_id bigint(20) unsigned NOT NULL,
product_id bigint(20) unsigned NOT NULL,
post_id bigint(20) unsigned NOT NULL DEFAULT 0,
placement varchar(40) NOT NULL DEFAULT '',
device varchar(10) NOT NULL DEFAULT '',
clicked_at datetime NOT NULL,
PRIMARY KEY  (id),
KEY clicked_at (clicked_at)
) $charset;",
				'CREATE TABLE ' . self::table( 'clicks_daily' ) . " (
day date NOT NULL,
product_id bigint(20) unsigned NOT NULL,
post_id bigint(20) unsigned NOT NULL DEFAULT 0,
clicks int(10) unsigned NOT NULL DEFAULT 0,
PRIMARY KEY  (day,product_id,post_id),
KEY product_id (product_id),
KEY post_id (post_id)
) $charset;",
				'CREATE TABLE ' . self::table( 'visits_daily' ) . " (
day date NOT NULL,
source varchar(20) NOT NULL,
post_id bigint(20) unsigned NOT NULL DEFAULT 0,
visits int(10) unsigned NOT NULL DEFAULT 0,
clicks int(10) unsigned NOT NULL DEFAULT 0,
PRIMARY KEY  (day,source,post_id)
) $charset;",
				'CREATE TABLE ' . self::table( 'post_products' ) . " (
post_id bigint(20) unsigned NOT NULL,
product_id bigint(20) unsigned NOT NULL,
PRIMARY KEY  (post_id,product_id),
KEY product_id (product_id)
) $charset;",
			)
		);
		update_option( self::OPTION, self::VERSION );
	}
}
