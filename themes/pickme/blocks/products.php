<?php
/** @var array<string, mixed> $a @var WP_Block $block */

declare(strict_types=1);

namespace PickMe\Theme;

defined( 'ABSPATH' ) || exit;

$limit  = max( 1, min( 12, (int) $a['jumlah'] ) );
$term   = get_queried_object();
$lead   = '';
$link   = (string) get_post_type_archive_link( PRODUCT );
$title  = $a['judul'];
switch ( $a['sumber'] ) {
	case 'kategori':
		$ids = $term instanceof \WP_Term ? product_ids( array( 'posts_per_page' => $limit, 'tax_query' => array( array( 'taxonomy' => $term->taxonomy, 'terms' => $term->term_id ) ) ) ) : array(); // phpcs:ignore WordPress.DB.SlowDBQuery
		$link = $term instanceof \WP_Term ? add_query_arg( 'kategori', $term->slug, $link ) : $link;
		break;
	case 'populer':
		$ids  = popular_product_ids( $limit );
		$lead = 'Diurutkan dari jumlah klik pembaca PickMe, bukan dari angka penjualan.';
		if ( ! $ids ) {
			// Belum ada klik: tampilkan produk terbaru dengan judul yang jujur.
			$ids   = product_ids( array( 'posts_per_page' => $limit ) );
			$title = 'Produk terbaru';
			$lead  = '';
		}
		break;
	default:
		$ids = product_ids( array( 'posts_per_page' => $limit ) );
}
$products = Product::many( $ids );
if ( ! $products ) {
	echo editor_hint( 'Belum ada produk', 'Tambahkan produk pertama di menu PickMe.' );
	return;
}
?>
<section class="pm-sec">
	<?php echo section_head( $title, $lead, 'Lihat semua produk', $link ); ?>
	<div class="pm-grid pm-grid--4"><?php echo implode( '', array_map( static fn ( Product $p, int $i ): string => product_card( $p, $i, 'h3', 'produk-' . $a['sumber'] ), $products, array_keys( $products ) ) ); ?></div>
</section>
