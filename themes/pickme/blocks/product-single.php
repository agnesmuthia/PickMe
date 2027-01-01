<?php
/** @var array<string, mixed> $a @var WP_Block $block */

declare(strict_types=1);

namespace PickMe\Theme;

defined( 'ABSPATH' ) || exit;

$product = Product::find( (int) ( $block->context['postId'] ?? get_queried_object_id() ) );
if ( ! $product ) {
	echo editor_hint( 'Halaman produk', 'Foto, harga, kelebihan, kekurangan, dan spesifikasi muncul di sini saat sebuah produk dibuka.' );
	return;
}
$term         = first_category( $product->id );
$alternatives = Product::many( array_diff( $product->alternatives, array( $product->id ) ) );
if ( ! $alternatives && $term ) {
	$alternatives = Product::many( product_ids( array( 'post__not_in' => array( $product->id ), 'tax_query' => array( array( 'taxonomy' => CATEGORY, 'terms' => $term->term_id ) ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
}
$alternatives = array_slice( $alternatives, 0, 4 );
$posts        = product_post_ids( $product->id, 3 );
$body         = trim( (string) apply_filters( 'the_content', get_post_field( 'post_content', $product->id ) ) ); // phpcs:ignore WordPress.NamingConventions
?>
<section class="pm-sec pm-product">
	<div class="pm-product__media"><div class="pm-thumb pm-tone-blue"><?php echo thumb( $product->id, 'large', $product->name, true ) . sample_badge( $product ); ?></div></div>
	<div class="pm-product__info">
		<div><?php echo '' !== $product->brand ? '<p class="pm-product__brand">' . esc_html( $product->brand ) . '</p>' : ''; ?><h1><?php echo esc_html( $product->name ); ?></h1></div>
		<?php echo '' !== $product->summary ? '<p class="pm-product__summary">' . esc_html( $product->summary ) . '</p>' : ''; ?>
		<?php echo verdict( $product ); ?>
		<div class="pm-buy">
			<p class="pm-buy__label">Harga indikatif</p>
			<?php echo price( $product->offer ) . shop_button( $product, 'halaman-produk' ); ?>
			<a class="pm-btn pm-btn--line" href="<?php echo esc_url( compare_url( array( $product, ...array_slice( $alternatives, 0, 2 ) ) ) ); ?>">Bandingkan dengan produk lain</a>
			<p class="pm-note">Harga dan stok bisa berubah. <?php echo esc_html( disclosure() ); ?></p>
		</div>
	</div>
</section>
<?php if ( $product->pros || $product->cons || '' !== $product->audience ) : ?>
<section class="pm-sec pm-sec--white">
	<?php echo section_head( 'Kelebihan dan kekurangan' ); ?>
	<div class="pm-proscons">
		<?php foreach ( array( array( 'Kelebihan', $product->pros, 'teal', 'plus' ), array( 'Yang perlu dipertimbangkan', $product->cons, 'orange', 'minus' ) ) as [ $title, $items, $color, $sign ] ) : ?>
			<?php if ( $items ) : ?>
		<div class="pm-tone-<?php echo $color; ?>"><h3><?php echo esc_html( $title ); ?></h3><ul><?php foreach ( $items as $item ) { echo '<li>' . icon( $sign ) . '<span>' . esc_html( $item ) . '</span></li>'; } ?></ul></div>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>
	<?php echo '' !== $product->audience ? '<p class="pm-lead"><strong>Cocok untuk:</strong> ' . esc_html( $product->audience ) . '</p>' : ''; ?>
</section>
<?php endif; ?>
<?php if ( '' !== $body ) : ?>
<section class="pm-sec"><div class="pm-prose"><?php echo $body; // phpcs:ignore WordPress.Security.EscapeOutput ?></div></section>
<?php endif; ?>
<?php if ( $product->facts ) : ?>
<section class="pm-sec pm-split pm-split--specs">
	<div>
		<h2 class="pm-h2">Spesifikasi</h2>
		<table class="pm-specs"><tbody>
			<?php
			foreach ( $product->facts as $fact ) :
				$source = esc_url( $fact->source_url, array( 'http', 'https' ) );
				?>
			<tr><th scope="row"><?php echo esc_html( $fact->label ); ?></th><td><?php echo '' !== $fact->value ? esc_html( $fact->value ) : 'Belum diverifikasi'; ?></td><td><span class="pm-badge pm-badge--<?php echo esc_attr( $fact->status->value ); ?>"><?php echo esc_html( $fact->status->label() ); ?></span><?php echo '' !== $source ? '<a class="pm-source" href="' . $source . '" rel="nofollow noopener" target="_blank">Sumber<span class="screen-reader-text"> ' . esc_html( $fact->label ) . ', membuka tab baru</span></a>' : ''; ?></td></tr>
			<?php endforeach; ?>
		</tbody></table>
	</div>
	<aside class="pm-aside"><h3>Dari mana data ini?</h3><p>Setiap baris spesifikasi punya status pemeriksaan. Yang belum bisa kami pastikan tidak ditandai “Terverifikasi”.</p><p>Diperbarui: <?php echo esc_html( (string) get_the_modified_date( 'j M Y', $product->id ) ); ?></p></aside>
</section>
<?php endif; ?>
<?php if ( $alternatives ) : ?>
<section class="pm-sec pm-sec--white">
	<?php echo section_head( 'Alternatif yang layak dilihat', '', 'Bandingkan semuanya', compare_url( array( $product, ...array_slice( $alternatives, 0, 3 ) ) ) ); ?>
	<div class="pm-grid pm-grid--4"><?php echo implode( '', array_map( product_card( ... ), $alternatives, array_keys( $alternatives ) ) ); ?></div>
</section>
<?php endif; ?>
<?php if ( $posts ) : ?>
<section class="pm-sec">
	<?php echo section_head( 'Baca sebelum membeli' ); ?>
	<div class="pm-grid pm-grid--3"><?php echo implode( '', array_map( article_card( ... ), $posts, array_keys( $posts ) ) ); ?></div>
</section>
	<?php
endif;
