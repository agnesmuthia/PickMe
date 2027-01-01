<?php
/** @var array<string, mixed> $a @var WP_Block $block */

declare(strict_types=1);

namespace PickMe\Theme;

defined( 'ABSPATH' ) || exit;

$terms   = array_filter( active_categories(), static fn ( \WP_Term $t ): bool => ! is_coming_soon( $t ) );
$budgets = finder_budgets();
$shop    = (string) get_post_type_archive_link( PRODUCT );
if ( ! $terms || ! $budgets || '' === $shop ) {
	echo editor_hint( $a['judul'], 'Bagian ini muncul setelah plugin Pickme Core aktif dan kategorinya dipilih.' );
	return;
}
$uid     = wp_unique_id( 'pm-cocok-' );
$ask     = finder_request();
$needs   = array_slice( finder_needs(), 0, 8 );
$results = ! is_front_page() && $ask['submitted'] ? finder_results() : array();
?>
<section class="pm-finder<?php echo is_front_page() ? ' pm-finder--lift' : ''; ?>" aria-labelledby="<?php echo esc_attr( $uid ); ?>">
	<form class="pm-finder__card" method="get" action="<?php echo esc_url( $shop ); ?>">
		<h2 id="<?php echo esc_attr( $uid ); ?>"><?php echo esc_html( $a['judul'] ); ?></h2>
		<p class="pm-finder__line">
			<label for="<?php echo esc_attr( $uid ); ?>-k">Saya mencari</label>
			<select id="<?php echo esc_attr( $uid ); ?>-k" name="pm_kategori"><option value="">semua kategori</option><?php foreach ( $terms as $term ) { echo '<option value="' . esc_attr( $term->slug ) . '"' . selected( $ask['category'], $term->term_id, false ) . '>' . esc_html( $term->name ) . '</option>'; } ?></select>
			<label for="<?php echo esc_attr( $uid ); ?>-m">dengan anggaran</label>
			<select id="<?php echo esc_attr( $uid ); ?>-m" name="pm_anggaran"><?php foreach ( $budgets as $amount => $label ) { echo '<option value="' . (int) $amount . '"' . selected( $ask['submitted'] ? $ask['budget'] : 0, $amount, false ) . '>' . esc_html( lcfirst( (string) $label ) ) . '</option>'; } ?></select>
		</p>
		<?php if ( $needs ) : ?>
		<fieldset class="pm-finder__needs"><legend>Yang penting buat saya</legend><?php foreach ( $needs as $need ) { echo '<label><input type="checkbox" name="pm_butuh[]" value="' . esc_attr( $need->slug ) . '"' . checked( in_array( $need->term_id, $ask['needs'], true ), true, false ) . '><span>' . esc_html( $need->name ) . '</span></label>'; } ?></fieldset>
		<?php endif; ?>
		<button class="pm-btn pm-btn--teal" type="submit">Tampilkan yang cocok <?php echo icon( 'arrow', 20 ); ?></button>
	</form>
</section>
<?php if ( ! is_front_page() && $ask['submitted'] ) : ?>
<section class="pm-sec pm-found">
	<?php if ( $results ) : ?>
		<?php echo section_head( 1 === count( $results ) ? 'Satu pilihan untukmu' : count( $results ) . ' pilihan untukmu', 'Diurutkan dari yang paling banyak memenuhi permintaanmu. Komisi tidak memengaruhi urutan ini.' ); ?>
	<div class="pm-grid pm-grid--n<?php echo count( $results ); ?>">
		<?php foreach ( $results as $i => $row ) : ?>
		<div class="pm-found__item"><ul class="pm-found__why"><?php
			foreach ( $row['matches'] as $name ) {
				echo '<li>' . dot() . esc_html( $name ) . '</li>';
			}
			foreach ( $row['misses'] as $name ) {
				echo '<li class="is-miss">' . dot( false ) . 'Tidak tercatat: ' . esc_html( $name ) . '</li>';
			}
			if ( $ask['budget'] ) {
				echo true === $row['in_budget'] ? '<li>' . dot() . 'Masuk anggaran</li>' : '<li class="is-miss">' . dot( false ) . 'Cek dulu harganya di toko</li>';
			}
			?></ul><?php echo product_card( $row['product'], $i, 'h3', 'finder', true ); ?></div>
		<?php endforeach; ?>
	</div>
		<?php if ( count( $results ) > 1 ) : ?>
	<div><a class="pm-btn pm-btn--line" href="<?php echo esc_url( compare_url( array_column( $results, 'product' ) ) ); ?>">Bandingkan <?php echo count( $results ); ?> produk ini</a></div>
		<?php endif; ?>
	<?php else : ?>
		<?php echo section_head( 'Belum ada yang cocok', 'Kami belum punya produk yang memenuhi permintaanmu. Coba naikkan anggaran atau kurangi syaratnya.' ); ?>
	<?php endif; ?>
</section>
<?php endif; ?>
