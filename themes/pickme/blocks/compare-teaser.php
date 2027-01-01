<?php
/** @var array<string, mixed> $a @var WP_Block $block */

declare(strict_types=1);

namespace PickMe\Theme;

defined( 'ABSPATH' ) || exit;

// Dua produk dari kategori yang sama, dimulai dari pilihan editor.
$pair = array();
foreach ( Product::many( array( ...featured_ids( 3 ), ...product_ids( array( 'posts_per_page' => 12 ) ) ) ) as $product ) {
	foreach ( Product::many( $product->alternatives ) as $other ) {
		if ( $other->id !== $product->id && '' !== $product->pick_if && '' !== $other->pick_if ) {
			$pair = array( $product, $other );
			break 2;
		}
	}
}
if ( ! $pair ) {
	echo editor_hint( $a['judul'], 'Bagian ini muncul setelah ada produk yang punya alternatif, dan keduanya berisi "Pilih kalau".' );
	return;
}
?>
<section class="pm-sec pm-sec--navy">
	<?php echo section_head( $a['judul'], 'Lihat perbedaannya berdampingan, lalu pilih yang sesuai dengan kebiasaanmu.' ); ?>
	<div class="pm-versus">
		<?php foreach ( $pair as $i => $product ) : ?>
			<?php echo $i ? '<span class="pm-versus__vs">vs</span>' : ''; ?>
		<div><div class="pm-thumb pm-tone-<?php echo tone( $i ); ?>"><?php echo thumb( $product->id ); ?></div><h3><?php echo esc_html( $product->name ); ?></h3><p class="pm-verdict"><?php echo dot(); ?><span>Pilih ini kalau <?php echo esc_html( $product->pick_if ); ?></span></p></div>
		<?php endforeach; ?>
	</div>
	<div><a class="pm-btn pm-btn--light" href="<?php echo esc_url( compare_url( $pair ) ); ?>">Buka perbandingan lengkap <?php echo icon( 'arrow', 20 ); ?></a></div>
</section>
