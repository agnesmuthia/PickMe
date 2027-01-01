<?php
/**
 * Membuat halaman dasar dengan satu tombol di dashboard. Halaman yang sudah ada tidak diubah.
 */

declare(strict_types=1);

namespace PickMe\Theme;

defined( 'ABSPATH' ) || exit;

const PAGES = array(
	'beranda'      => 'Beranda',
	'kategori'     => 'Kategori',
	'perbandingan' => 'Perbandingan',
	'blog'         => 'Blog',
	'tentang-kami' => 'Tentang Kami',
);

/** @return array<string, string> */
function missing_pages(): array {
	return array_filter( PAGES, static fn ( string $slug ): bool => ! get_page_by_path( $slug ), ARRAY_FILTER_USE_KEY );
}

add_action(
	'admin_notices',
	static function (): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( isset( $_GET['pickme_siap'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-success is-dismissible"><p>Halaman PickMe sudah siap. Lengkapi Tentang Kami dengan siapa pengelolanya dan cara menghubungimu sebelum situs tayang.' . ( 'id_ID' === get_option( 'WPLANG' ) ? '' : ' Bahasa Indonesia belum terpasang, pilih lewat Settings, General, Site Language.' ) . '</p></div>';
			return;
		}
		$missing = missing_pages();
		if ( ! $missing ) {
			return;
		}
		printf(
			'<div class="notice notice-info"><p><strong>Tema PickMe:</strong> halaman %s belum ada. Tombol ini membuatnya, menjadikan Beranda sebagai halaman depan, mengatur alamat artikel menjadi nama artikel, dan memasang Bahasa Indonesia untuk situs. Bahasa dashboard-mu tetap.</p><form method="post" action="%s" style="margin-bottom:12px"><input type="hidden" name="action" value="pickme_pages">%s<button class="button button-primary">Siapkan halaman PickMe</button></form></div>',
			esc_html( implode( ', ', $missing ) ),
			esc_url( admin_url( 'admin-post.php' ) ),
			wp_nonce_field( 'pickme_pages', '_wpnonce', true, false ) // phpcs:ignore WordPress.Security.EscapeOutput
		);
	}
);

add_action(
	'admin_post_pickme_pages',
	static function (): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Kamu tidak punya izin untuk langkah ini.', '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'pickme_pages' );

		foreach ( missing_pages() as $slug => $title ) {
			wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_name'    => $slug,
					'post_title'   => $title,
					'post_content' => 'tentang-kami' === $slug ? '<!-- wp:paragraph --><p>PickMe adalah platform rekomendasi produk, perbandingan, dan panduan belanja yang membantu masyarakat Indonesia memilih produk sesuai kebutuhan dan anggaran.</p><!-- /wp:paragraph -->' : '',
				)
			);
		}

		// Pengaturan yang sudah dipilih pengelola tidak ditimpa.
		if ( 'page' !== get_option( 'show_on_front' ) ) {
			update_option( 'page_on_front', get_page_by_path( 'beranda' )->ID ?? 0 );
			update_option( 'page_for_posts', get_page_by_path( 'blog' )->ID ?? 0 );
			update_option( 'show_on_front', 'page' );
		}
		if ( '/%postname%/' !== get_option( 'permalink_structure' ) ) {
			global $wp_rewrite;
			$wp_rewrite->set_permalink_structure( '/%postname%/' );
		}
		if ( 'id_ID' !== get_option( 'WPLANG' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/translation-install.php';
			$user = wp_get_current_user();
			$old  = get_user_locale( $user );
			if ( 'id_ID' === wp_download_language_pack( 'id_ID' ) ) {
				if ( '' === (string) $user->locale ) {
					update_user_meta( $user->ID, 'locale', $old );
				}
				update_option( 'WPLANG', 'id_ID' );
			}
		}
		flush_rewrite_rules();
		wp_safe_redirect( admin_url( 'index.php?pickme_siap=1' ) );
		exit;
	}
);
