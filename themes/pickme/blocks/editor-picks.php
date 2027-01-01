<?php
/** @var array<string, mixed> $a @var WP_Block $block */

declare(strict_types=1);

namespace PickMe\Theme;

defined( 'ABSPATH' ) || exit;

$products = Product::many( featured_ids( 3 ) );
if ( ! $products ) {
	echo editor_hint( 'Pilihan editor masih kosong', 'Tandai sampai tiga produk sebagai pilihan editor di Pickme Core.' );
	return;
}
?>
<section class="pm-sec pm-sec--white">
	<?php echo section_head( $a['judul'], 'Setiap pilihan menjelaskan siapa yang cocok memakainya, dan siapa yang sebaiknya mencari yang lain.' ); ?>
	<div class="pm-picks pm-picks--<?php echo count( $products ); ?>">
		<?php foreach ( $products as $i => $product ) : ?>
		<article class="pm-pickcard">
			<div class="pm-thumb pm-tone-<?php echo array( 'blue', 'orange', 'teal' )[ $i ]; ?>"><?php echo thumb( $product->id, 0 === $i ? 'large' : 'medium_large' ) . sample_badge( $product ); ?></div>
			<div class="pm-pickcard__body">
				<h3><a href="<?php echo esc_url( $product->permalink ); ?>"><?php echo esc_html( $product->name ); ?></a></h3>
				<?php
				echo verdict( $product ) . price( $product->offer );
				if ( 0 === $i && $product->offer ) {
					echo '<div>' . shop_button( $product, 'pilihan-editor' ) . '</div>';
				}
				?>
			</div>
		</article>
		<?php endforeach; ?>
	</div>
	<p class="pm-note"><?php echo esc_html( disclosure() ); ?></p>
</section>
