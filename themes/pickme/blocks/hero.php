<?php
/** @var array<string, mixed> $a @var WP_Block $block */

declare(strict_types=1);

namespace PickMe\Theme;

defined( 'ABSPATH' ) || exit;

$uid  = wp_unique_id( 'pm-hero-' );
$opts = array();
foreach ( array( 1, 2, 3 ) as $n ) {
	if ( '' !== trim( $a[ "label$n" ] ) ) {
		$opts[] = array(
			'label' => $a[ "label$n" ],
			'url'   => $a[ "url$n" ] ?: add_query_arg( 's', rawurlencode( $a[ "label$n" ] ), home_url( '/' ) ),
			'img'   => $a[ "gambar$n" ],
		);
	}
}
?>
<section class="pm-hero">
	<div class="pm-hero__text">
		<h1><?php echo esc_html( $a['judul'] ); ?></h1>
		<p><?php echo esc_html( $a['teks'] ); ?></p>
		<form class="pm-search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<label for="<?php echo esc_attr( $uid ); ?>-s">Kamu sedang mencari apa?</label>
			<input id="<?php echo esc_attr( $uid ); ?>-s" type="search" name="s" placeholder="Misalnya laptop untuk kuliah" required>
			<button class="pm-btn pm-btn--blue" type="submit"><?php echo icon( 'search', 20 ); ?> Cari</button>
		</form>
	</div>
	<?php if ( $opts ) : ?>
	<fieldset class="pm-pick">
		<legend class="screen-reader-text">Contoh kebutuhan</legend>
		<div class="pm-pick__stem" aria-hidden="true"></div>
		<div class="pm-pick__ring" aria-hidden="true"><span></span></div>
		<div class="pm-pick__options">
			<?php foreach ( $opts as $i => $opt ) : ?>
			<div class="pm-pick__option">
				<input type="radio" name="<?php echo esc_attr( $uid ); ?>" id="<?php echo esc_attr( "$uid-$i" ); ?>" <?php checked( 0, $i ); ?>>
				<label for="<?php echo esc_attr( "$uid-$i" ); ?>"><?php echo esc_html( $opt['label'] ); ?></label>
				<img class="pm-pick__img" src="<?php echo asset( 'img/' . sanitize_key( $opt['img'] ) . '.svg' ); ?>" width="400" height="400" alt="" <?php echo 0 === $i ? 'fetchpriority="high"' : 'loading="lazy"'; ?>>
				<a href="<?php echo esc_url( $opt['url'] ); ?>">Lihat pilihannya <?php echo icon( 'arrow', 18 ); ?></a>
			</div>
			<?php endforeach; ?>
		</div>
	</fieldset>
	<?php endif; ?>
</section>
