<?php
/** @var array<string, mixed> $a @var WP_Block $block */

declare(strict_types=1);

namespace PickMe\Theme;

defined( 'ABSPATH' ) || exit;

$products = array_slice( Product::many( compare_ids() ), 0, 4 );
$count    = count( $products );
$all      = product_ids( array( 'posts_per_page' => 200, 'orderby' => 'title', 'order' => 'ASC' ) );

// Gabungkan semua nama spesifikasi, lalu tandai baris yang nilainya sama.
$rows = array();
foreach ( $products as $i => $product ) {
	foreach ( $product->facts as $fact ) {
		$rows[ $fact->label ][ $i ] = '' !== $fact->value ? $fact->value : null;
	}
}
$cells = array();
foreach ( $rows as $label => $values ) {
	$line = array();
	for ( $i = 0; $i < $count; $i++ ) {
		$line[] = $values[ $i ] ?? null;
	}
	$cells[] = array( 'label' => $label, 'same' => ! in_array( null, $line, true ) && 1 === count( array_unique( $line ) ), 'html' => array_map( static fn ( ?string $v ): string => null === $v ? '<span class="pm-unknown">Belum diverifikasi</span>' : esc_html( $v ), $line ) );
}
$list = static fn ( array $items ): string => $items ? implode( '<br>', array_map( esc_html( ... ), $items ) ) : '<span class="pm-unknown">Belum diisi</span>';
$text = static fn ( string $v ): string => '' !== $v ? esc_html( $v ) : '<span class="pm-unknown">Belum diisi</span>';
$table = array(
	array( 'label' => 'Harga indikatif', 'same' => false, 'html' => array_map( static fn ( Product $p ): string => price( $p->offer ), $products ) ),
	...$cells,
	array( 'label' => 'Kelebihan', 'same' => false, 'html' => array_map( static fn ( Product $p ): string => $list( $p->pros ), $products ) ),
	array( 'label' => 'Kekurangan', 'same' => false, 'html' => array_map( static fn ( Product $p ): string => $list( $p->cons ), $products ) ),
	array( 'label' => 'Cocok untuk', 'same' => false, 'html' => array_map( static fn ( Product $p ): string => $text( $p->audience ), $products ) ),
);
$has_same = in_array( true, array_column( $table, 'same' ), true );
?>
<section class="pm-sec pm-sec--navy pm-comparehead">
	<h1 class="pm-h1"><?php echo $count > 1 ? esc_html( implode( ' vs ', array_map( static fn ( Product $p ): string => $p->name, $products ) ) ) : 'Bandingkan produk sebelum memilih'; ?></h1>
	<?php if ( $products ) : ?>
	<ul class="pm-slots">
		<?php foreach ( $products as $product ) : ?>
		<li><?php echo dot(); ?><span><?php echo esc_html( $product->name ); ?></span><a href="<?php echo esc_url( compare_url( array_values( array_filter( $products, static fn ( Product $p ): bool => $p->id !== $product->id ) ) ) ); ?>" aria-label="Hapus <?php echo esc_attr( $product->name ); ?>"><?php echo icon( 'close', 20 ); ?></a></li>
		<?php endforeach; ?>
	</ul>
	<?php endif; ?>
	<?php if ( $all && $count < 4 ) : ?>
	<form class="pm-picker" method="get" action="<?php echo esc_url( page_url( 'perbandingan' ) ); ?>">
		<?php
		foreach ( $products as $product ) {
			echo '<input type="hidden" name="pilih[]" value="' . esc_attr( $product->slug ) . '">';
		}
		$chosen  = wp_list_pluck( $products, 'id' );
		$options = '';
		foreach ( array_diff( $all, $chosen ) as $id ) {
			$options .= '<option value="' . esc_attr( (string) get_post_field( 'post_name', $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</option>';
		}
		for ( $n = $count + 1; $n <= max( 2, $count + 1 ); $n++ ) :
			?>
		<p><label for="pm-p<?php echo (int) $n; ?>"><?php echo $count ? 'Tambah produk' : 'Produk ' . (int) $n; ?></label><select id="pm-p<?php echo (int) $n; ?>" name="pilih[]" <?php echo $n <= 2 ? 'required' : ''; ?>><option value="">Pilih produk</option><?php echo $options; ?></select></p>
		<?php endfor; ?>
		<button class="pm-btn pm-btn--blue" type="submit"><?php echo $count ? 'Tambahkan' : 'Bandingkan'; ?></button>
	</form>
	<?php elseif ( ! $all ) : ?>
	<p class="pm-lead">Belum ada produk yang bisa dibandingkan.</p>
	<?php endif; ?>
</section>
<?php
if ( $count < 2 ) {
	return;
}
$needs = array_filter( $products, static fn ( Product $p ): bool => '' !== $p->pick_if );
if ( $needs ) :
	?>
<section class="pm-sec">
	<?php echo section_head( 'Rekomendasi berdasarkan kebutuhan' ); ?>
	<div class="pm-needs"><?php foreach ( array_values( $needs ) as $i => $product ) { echo '<div class="pm-tone-' . tone( $i ) . '"><p class="pm-needs__name">' . dot() . esc_html( $product->name ) . '</p><p>Pilih kalau ' . esc_html( $product->pick_if ) . '</p></div>'; } ?></div>
</section>
<?php endif; ?>
<section class="pm-sec pm-sec--white pm-compare">
	<?php echo section_head( 'Perbedaan lengkap' ); ?>
	<?php if ( $has_same ) : ?>
	<label class="pm-toggle"><input type="checkbox" class="pm-onlydiff"><span>Hanya tampilkan yang berbeda</span></label>
	<?php endif; ?>
	<table class="pm-table">
		<thead><tr><th scope="col">Yang dibandingkan</th><?php foreach ( $products as $product ) : ?><th scope="col"><div class="pm-table__img"><?php echo thumb( $product->id, 'medium' ); ?></div><a href="<?php echo esc_url( $product->permalink ); ?>"><?php echo esc_html( $product->name ); ?></a><?php echo sample_badge( $product ); ?></th><?php endforeach; ?></tr></thead>
		<tbody><?php foreach ( $table as $row ) : ?><tr<?php echo $row['same'] ? ' class="is-same"' : ''; ?>><th scope="row"><?php echo esc_html( (string) $row['label'] ); ?></th><?php foreach ( $row['html'] as $cell ) { echo '<td>' . $cell . '</td>'; } ?></tr><?php endforeach; ?></tbody>
		<tfoot><tr><td></td><?php foreach ( $products as $product ) { echo '<td>' . shop_button( $product, 'tabel-perbandingan', 'Cek di toko' ) . '</td>'; } ?></tr></tfoot>
	</table>
	<div class="pm-comparecards">
		<?php foreach ( $products as $i => $product ) : ?>
		<article><div class="pm-comparecards__head pm-tone-<?php echo tone( $i ); ?>"><?php echo thumb( $product->id, 'thumbnail' ); ?><h3><a href="<?php echo esc_url( $product->permalink ); ?>"><?php echo esc_html( $product->name ); ?></a></h3></div>
			<dl><?php foreach ( $table as $row ) { echo '<div' . ( $row['same'] ? ' class="is-same"' : '' ) . '><dt>' . esc_html( (string) $row['label'] ) . '</dt><dd>' . $row['html'][ $i ] . '</dd></div>'; } ?></dl>
			<div class="pm-comparecards__foot"><?php echo shop_button( $product, 'kartu-perbandingan', 'Cek di toko' ); ?></div></article>
		<?php endforeach; ?>
	</div>
	<p class="pm-note">Harga dan stok bisa berubah. <?php echo esc_html( disclosure() ); ?></p>
</section>
