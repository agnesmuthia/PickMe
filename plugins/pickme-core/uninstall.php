<?php
/**
 * Dijalankan hanya saat plugin dihapus dari dashboard.
 * Data dipertahankan, kecuali admin mencentang penghapusan data di Pengaturan.
 */

declare(strict_types=1);

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$settings = get_option( 'pickme_core_settings', array() );
if ( empty( $settings['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( get_posts( array( 'post_type' => 'pickme_product', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
	wp_delete_post( $id, true );
}
// Artikel dan foto contoh ikut dihapus. Artikel buatan admin tetap ada.
foreach ( get_posts( array( 'post_type' => array( 'post', 'attachment' ), 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash', 'inherit' ), 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_pickme_sample', 'meta_value' => '1' ) ) as $id ) {
	wp_delete_post( $id, true );
}
foreach ( array( 'offers', 'clicks', 'clicks_daily', 'visits_daily', 'post_products' ) as $table ) {
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'pickme_' . $table ) );
}
foreach ( array( 'pickme_core_settings', 'pickme_core_db', 'pickme_core_seeded', 'pickme_core_version', 'pickme_core_monitor', 'pickme_core_links', 'pickme_core_growth', 'pickme_core_indexnow_queue', 'pickme_core_indexnow_log' ) as $option ) {
	delete_option( $option );
}
