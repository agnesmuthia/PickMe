<?php
/**
 * Title: Header PickMe
 * Slug: pickme/header
 * Categories: header
 * Block Types: core/template-part/header
 * Inserter: no
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$pickme_menu = array(
	'Beranda'         => home_url( '/' ),
	'Kategori'        => home_url( user_trailingslashit( '/kategori' ) ),
	'Perbandingan'    => home_url( user_trailingslashit( '/perbandingan' ) ),
	'Rekomendasi'     => home_url( user_trailingslashit( '/format/rekomendasi' ) ),
	'Panduan Belanja' => home_url( user_trailingslashit( '/format/panduan' ) ),
	'Blog'            => home_url( user_trailingslashit( '/blog' ) ),
	'Tentang Kami'    => home_url( user_trailingslashit( '/tentang-kami' ) ),
);
?>
<!-- wp:group {"className":"pm-header","layout":{"type":"default"}} -->
<div class="wp-block-group pm-header">
<!-- wp:html -->
<a class="pm-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/img/logo-horizontal-terang.svg' ) ); ?>" width="144" height="52" alt="PickMe, ke beranda"></a>
<!-- /wp:html -->
<!-- wp:navigation {"overlayMenu":"mobile","className":"pm-nav","ariaLabel":"Menu utama"} -->
<?php foreach ( $pickme_menu as $pickme_label => $pickme_url ) : ?>
<!-- wp:navigation-link <?php echo wp_json_encode( array( 'label' => $pickme_label, 'url' => $pickme_url, 'kind' => 'custom' ), JSON_UNESCAPED_SLASHES ); ?> /-->
<?php endforeach; ?>
<!-- /wp:navigation -->
<!-- wp:search {"label":"Cari","showLabel":false,"placeholder":"Cari produk atau panduan","buttonText":"Cari","buttonPosition":"button-only","buttonUseIcon":true,"className":"pm-headsearch"} /-->
</div>
<!-- /wp:group -->
