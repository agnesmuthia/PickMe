<?php
/** @var array<string, mixed> $a @var WP_Block $block */

declare(strict_types=1);

namespace PickMe\Theme;

defined( 'ABSPATH' ) || exit;

$uid   = wp_unique_id( 'pm-hero-' );
$ideas = array_filter( array_map( trim( ... ), array( $a['label1'], $a['label2'], $a['label3'] ) ) );
$photo = $a['foto'] ? wp_get_attachment_image( (int) $a['foto'], 'full', false, array( 'class' => 'pm-hero__photo', 'alt' => '', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '100vw' ) ) : '';
?>
<section class="pm-hero">
	<?php if ( '' !== $photo ) : ?>
		<?php echo $photo; // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<?php else : ?>
	<picture><source media="(max-width:900px)" srcset="<?php echo asset( 'img/hero-hp.webp' ); ?>" width="900" height="829"><img class="pm-hero__photo" src="<?php echo asset( 'img/hero.webp' ); ?>" width="1920" height="1080" alt="" fetchpriority="high"></picture>
	<?php endif; ?>
	<div class="pm-hero__text">
		<h1><?php echo esc_html( $a['judul'] ); ?></h1>
		<p><?php echo esc_html( $a['teks'] ); ?></p>
		<form class="pm-bigsearch" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<label class="screen-reader-text" for="<?php echo esc_attr( $uid ); ?>">Cari produk atau panduan</label>
			<?php echo icon( 'search', 22 ); ?>
			<input id="<?php echo esc_attr( $uid ); ?>" type="search" name="s" placeholder="Kamu sedang mencari apa?" required>
			<button class="pm-btn pm-btn--blue" type="submit">Cari</button>
		</form>
		<?php if ( $ideas ) : ?>
		<p class="pm-hero__ideas"><span>Misalnya</span><?php foreach ( $ideas as $idea ) { echo ' <a href="' . esc_url( add_query_arg( 's', rawurlencode( $idea ), home_url( '/' ) ) ) . '">' . esc_html( $idea ) . '</a>'; } ?></p>
		<?php endif; ?>
	</div>
</section>
