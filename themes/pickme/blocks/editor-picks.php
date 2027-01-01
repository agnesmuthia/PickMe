<?php
/** @var array<string, mixed> $a @var WP_Block $block */

declare(strict_types=1);

namespace PickMe\Theme;

defined( 'ABSPATH' ) || exit;

$products = Product::many( featured_ids( 4 ) );
if ( ! $products ) {
	echo editor_hint( 'Pilihan editor masih kosong', 'Tandai sampai empat produk sebagai pilihan editor di Pickme Core.' );
	return;
}
?>
<section class="pm-sec">
	<?php echo section_head( $a['judul'], 'Setiap pilihan menjelaskan siapa yang cocok memakainya, dan siapa yang sebaiknya mencari yang lain.', 'Lihat semua produk', (string) get_post_type_archive_link( PRODUCT ) ); ?>
	<div class="pm-grid pm-grid--4 pm-grid--n<?php echo count( $products ); ?>"><?php foreach ( $products as $i => $product ) { echo product_card( $product, $i, 'h3', 'pilihan-editor', true ); } ?></div>
	<p class="pm-note"><?php echo esc_html( disclosure() ); ?></p>
</section>
