<?php
/**
 * Dukungan tema, CSS, favicon, dan penyesuaian kecil pada WordPress.
 */

declare(strict_types=1);

namespace PickMe\Theme;

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function (): void {
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'editor-styles' );
		add_editor_style( 'assets/css/theme.css' );
		remove_theme_support( 'core-block-patterns' );
	}
);

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		$file = get_theme_file_path( 'assets/css/theme.css' );
		wp_enqueue_style( 'pickme-theme', get_theme_file_uri( 'assets/css/theme.css' ), array(), (string) filemtime( $file ) );
		wp_style_add_data( 'pickme-theme', 'path', $file );
	}
);

// Huruf dimuat lebih awal supaya judul tidak bergeser saat halaman dibuka.
add_filter(
	'wp_preload_resources',
	static function ( array $resources ): array {
		$resources[] = array(
			'href'        => get_theme_file_uri( 'assets/fonts/plus-jakarta-sans.woff2' ),
			'as'          => 'font',
			'type'        => 'font/woff2',
			'crossorigin' => 'anonymous',
		);
		return $resources;
	}
);

// Favicon bawaan tema. Site Icon dari dashboard selalu menang bila diisi.
add_action(
	'wp_head',
	static function (): void {
		if ( ! has_site_icon() ) {
			printf( '<link rel="icon" href="%s" type="image/svg+xml"><link rel="icon" href="%s" sizes="32x32"><link rel="apple-touch-icon" href="%s">' . "\n", asset( 'icons/favicon.svg' ), asset( 'icons/favicon.ico' ), asset( 'icons/apple-touch-icon.png' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '<meta name="theme-color" content="#172554">' . "\n";
	}
);

// Halaman kategori: daftar utama hanya artikel, karena produk tampil di blok tersendiri.
add_action(
	'pre_get_posts',
	static function ( \WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}
		if ( $query->is_tax( CATEGORY ) ) {
			$query->set( 'post_type', 'post' );
			$query->set( 'posts_per_page', 9 );
		} elseif ( $query->is_post_type_archive( PRODUCT ) || $query->is_tax( BRAND ) ) {
			$query->set( 'posts_per_page', 12 );
			$term = filtered_category();
			if ( $term && $query->is_post_type_archive( PRODUCT ) ) {
				$query->set( 'tax_query', array( array( 'taxonomy' => CATEGORY, 'terms' => $term->term_id ) ) );
			}
		} elseif ( $query->is_search() && ! $query->get( 'post_type' ) ) {
			$query->set( 'post_type', array_filter( array( 'post', post_type_exists( PRODUCT ) ? PRODUCT : '' ) ) );
			$query->set( 'posts_per_page', 12 );
		}
	}
);

/** Kategori dari /produk/?kategori=slug, dipakai tautan "Lihat semua produk" di halaman kategori. */
function filtered_category(): ?\WP_Term {
	$slug = $_GET['kategori'] ?? ''; // phpcs:ignore WordPress.Security
	$term = is_string( $slug ) && '' !== $slug && taxonomy_exists( CATEGORY ) ? get_term_by( 'slug', sanitize_title( wp_unslash( $slug ) ), CATEGORY ) : false;
	return $term instanceof \WP_Term ? $term : null;
}

add_filter(
	'get_the_archive_title',
	static function ( string $title ): string {
		if ( ! is_post_type_archive( PRODUCT ) ) {
			return $title;
		}
		$term = filtered_category();
		if ( finder_request()['submitted'] ) {
			return 'Semua produk';
		}
		return $term ? esc_html( $term->name ) : $title;
	}
);

// Perbandingan rakitan dan hasil saringan pengunjung tidak diindeks, agar Google tidak menemui ribuan alamat mirip.
add_filter(
	'wp_robots',
	static fn ( array $robots ): array => is_custom_compare() ? array( 'noindex' => true, 'follow' => true ) : $robots
);
add_filter(
	'rank_math/frontend/robots',
	static fn ( array $robots ): array => is_custom_compare() ? array( 'index' => 'noindex', 'follow' => 'follow' ) : $robots
);

function is_custom_compare(): bool {
	return ( is_page( 'perbandingan' ) && isset( $_GET['produk'] ) ) || ( is_post_type_archive( PRODUCT ) && ( finder_request()['submitted'] || filtered_category() ) ); // phpcs:ignore WordPress.Security.NonceVerification
}

// Formulir perbandingan mengirim produk[]; ubah menjadi alamat rapi ?produk=slug-a,slug-b.
add_action(
	'template_redirect',
	static function (): void {
		if ( ! is_page( 'perbandingan' ) || ! is_array( $_GET['pilih'] ?? null ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$slugs = array_unique( array_filter( array_map( static fn ( $v ): string => is_string( $v ) ? sanitize_title( wp_unslash( $v ) ) : '', $_GET['pilih'] ) ) ); // phpcs:ignore WordPress.Security
		$url   = page_url( 'perbandingan' );
		wp_safe_redirect( $slugs ? add_query_arg( 'produk', implode( ',', array_slice( $slugs, 0, 4 ) ), $url ) : $url );
		exit;
	}
);

// Jejak halaman memakai Kategori Produk, bukan kategori bawaan blog ("Uncategorized").
add_filter(
	'block_core_breadcrumbs_post_type_settings',
	static fn ( array $settings, string $type ): array => in_array( $type, array( 'post', PRODUCT ), true ) ? array( 'taxonomy' => CATEGORY ) + $settings : $settings,
	10,
	2
);
add_filter(
	'block_core_breadcrumbs_items',
	static function ( array $items ): array {
		$default = is_singular( 'post' ) ? get_term( (int) get_option( 'default_category' ), 'category' ) : null;
		$link    = $default instanceof \WP_Term ? get_term_link( $default ) : '';
		return array_values( array_filter( $items, static fn ( array $item ): bool => ! is_string( $link ) || '' === $link || ( $item['url'] ?? '' ) !== $link ) );
	}
);

// Beberapa kata bawaan WordPress tetap berbahasa Indonesia walau paket bahasa belum terpasang.
if ( ! is_admin() && ! str_starts_with( get_locale(), 'id' ) ) {
	$words = static fn ( string $out, string $text ): string => match ( $text ) {
		'Home'                                => 'Beranda',
		'Search results'                      => 'Hasil pencarian',
		'Search results for: &#8220;%s&#8221;' => 'Hasil pencarian: &#8220;%s&#8221;',
		'Search results for: "%s"'            => 'Hasil pencarian: "%s"',
		'Page not found'                      => 'Halaman tidak ditemukan',
		'Page %s'                             => 'Halaman %s',
		'%1$s–%2$s minutes'                   => 'Waktu baca %1$s–%2$s menit',
		default                               => $out,
	};
	add_filter( 'gettext_default', $words, 10, 2 );
	add_filter( 'gettext_with_context_default', $words, 10, 2 );
	add_filter( 'ngettext_default', static fn ( string $out, string $single ): string => '%s minute' === $single ? 'Waktu baca %s menit' : $out, 10, 2 );
}

// Menu "Kategori" membuka daftar kategori. Dipasang saat tampil, jadi daftarnya selalu ikut dashboard
// dan tetap jalan pada menu yang sudah diedit lewat Site Editor.
add_filter(
	'block_core_navigation_render_inner_blocks',
	static function ( \WP_Block_List $items ): \WP_Block_List {
		$terms = active_categories();
		$path  = static fn ( string $url ): string => untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) );
		$all   = $path( home_url( '/kategori' ) );
		$link  = static fn ( array $attrs ): array => array( 'blockName' => 'core/navigation-link', 'attrs' => $attrs + array( 'kind' => 'custom' ), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() );
		if ( ! $terms ) {
			return $items;
		}
		foreach ( $items as $i => $item ) {
			$url = (string) ( $item->parsed_block['attrs']['url'] ?? '' );
			if ( 'core/navigation-link' !== $item->name || $path( $url ) !== $all ) {
				continue;
			}
			$children = array_map(
				static fn ( \WP_Term $t ): array => $link( array( 'label' => $t->name, 'url' => (string) get_term_link( $t ) ) + ( is_coming_soon( $t ) ? array( 'description' => 'Segera hadir' ) : array() ) ),
				$terms
			);
			$children[] = $link( array( 'label' => 'Lihat semua kategori', 'url' => $url, 'className' => 'pm-nav__all' ) );
			$items[ $i ] = new \WP_Block(
				array(
					'blockName'    => 'core/navigation-submenu',
					'attrs'        => array( 'className' => 'pm-nav__cats' ) + $item->parsed_block['attrs'],
					'innerBlocks'  => $children,
					'innerHTML'    => '',
					'innerContent' => array_fill( 0, count( $children ), null ),
				),
				array( 'showSubmenuIcon' => true ) + $item->context
			);
		}
		return $items;
	}
);

// Tandai menu yang sedang dibuka, juga untuk tautan biasa di blok Navigation.
add_filter(
	'render_block',
	static function ( string $html, array $block ): string {
		if ( ! in_array( $block['blockName'], array( 'core/navigation-link', 'core/navigation-submenu' ), true ) || str_contains( (string) ( $block['attrs']['className'] ?? '' ), 'pm-nav__all' ) ) {
			return $html;
		}
		$path = static fn ( string $url ): string => untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) );
		$url  = (string) ( $block['attrs']['url'] ?? '' );
		if ( '' === $url || is_search() || is_404() || $path( $url ) !== $path( (string) ( $_SERVER['REQUEST_URI'] ?? '' ) ) ) { // phpcs:ignore WordPress.Security
			return $html;
		}
		$tags = new \WP_HTML_Tag_Processor( $html );
		if ( $tags->next_tag( 'li' ) ) {
			$tags->add_class( 'is-current' );
		}
		if ( $tags->next_tag( 'a' ) ) {
			$tags->set_attribute( 'aria-current', 'page' );
		}
		return $tags->get_updated_html();
	},
	10,
	2
);

/**
 * Daftar isi artikel: beri id pada setiap H2 lalu simpan judulnya.
 *
 * @return array{html: string, items: list<array{id: string, text: string}>}
 */
function outline( string $html ): array {
	$items = array();
	$used  = array();
	$html  = (string) preg_replace_callback(
		'#<h2\b([^>]*)>(.*?)</h2>#is',
		static function ( array $m ) use ( &$items, &$used ): string {
			$text = trim( wp_strip_all_tags( $m[2] ) );
			if ( '' === $text ) {
				return $m[0];
			}
			if ( preg_match( '/\bid=["\']([^"\']+)["\']/', $m[1], $found ) ) {
				$items[] = array( 'id' => $found[1], 'text' => $text );
				return $m[0];
			}
			$base = sanitize_title( $text ) ?: 'bagian';
			$id   = $base;
			for ( $n = 2; isset( $used[ $id ] ); $n++ ) {
				$id = $base . '-' . $n;
			}
			$used[ $id ] = true;
			$items[]     = array( 'id' => $id, 'text' => $text );
			return '<h2 id="' . esc_attr( $id ) . '"' . $m[1] . '>' . $m[2] . '</h2>';
		},
		$html
	);
	return array( 'html' => $html, 'items' => $items );
}

add_filter(
	'the_content',
	static fn ( string $html ): string => is_singular( 'post' ) && in_the_loop() ? outline( $html )['html'] : $html,
	20
);
