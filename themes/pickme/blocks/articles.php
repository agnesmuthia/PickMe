<?php
/** @var array<string, mixed> $a @var WP_Block $block */

declare(strict_types=1);

namespace PickMe\Theme;

defined( 'ABSPATH' ) || exit;

$style = $a['gaya'];
$limit = max( 1, min( 12, (int) $a['jumlah'] ) );
$args  = array( 'post_type' => 'post', 'posts_per_page' => $limit, 'fields' => 'ids', 'no_found_rows' => true, 'ignore_sticky_posts' => true );
$link  = '';
if ( 'populer' === $style ) {
	$ids = popular_post_ids( $limit );
} else {
	if ( 'semua' !== $a['format'] ) {
		$link = format_url( $a['format'] );
		if ( '' === $link ) {
			$ids = array();
		}
		$args['tax_query'] = array( array( 'taxonomy' => FORMAT, 'field' => 'slug', 'terms' => $a['format'] ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	$ids ??= get_posts( $args );
}
if ( ! $ids ) {
	echo editor_hint( $a['judul'], 'populer' === $style ? 'Bagian ini muncul setelah ada klik yang tercatat dari artikel.' : 'Bagian ini muncul setelah ada artikel dengan format yang sesuai.' );
	return;
}

if ( 'kartu' === $style ) :
	?>
<section class="pm-sec pm-sec--white">
	<?php echo section_head( $a['judul'], '', 'Lihat semua', $link ); ?>
	<div class="pm-grid pm-grid--3"><?php echo implode( '', array_map( article_card( ... ), $ids, array_keys( $ids ) ) ); ?></div>
</section>
<?php elseif ( 'daftar' === $style ) : ?>
<section class="pm-sec pm-sec--teal pm-split">
	<div><h2 class="pm-h2"><?php echo esc_html( $a['judul'] ); ?></h2><p class="pm-lead">Panduan belanja PickMe menjelaskan istilah teknis dengan bahasa sehari-hari.</p></div>
	<ul class="pm-rows">
		<?php foreach ( $ids as $id ) : ?>
		<li><a href="<?php echo esc_url( (string) get_permalink( $id ) ); ?>"><span><strong><?php echo esc_html( get_the_title( $id ) ); ?></strong><span><?php echo esc_html( wp_trim_words( get_the_excerpt( $id ), 14 ) ); ?></span></span><?php echo icon( 'arrow', 24 ); ?></a></li>
		<?php endforeach; ?>
	</ul>
</section>
<?php elseif ( 'anggaran' === $style ) : ?>
<section class="pm-sec pm-sec--white">
	<?php echo section_head( $a['judul'], '', 'Lihat semua', $link ); ?>
	<ul class="pm-budget">
		<?php foreach ( $ids as $id ) : ?>
		<li><a href="<?php echo esc_url( (string) get_permalink( $id ) ); ?>"><span class="pm-budget__line"><?php echo dot(); ?></span><strong><?php echo esc_html( get_the_title( $id ) ); ?></strong><span><?php echo esc_html( wp_trim_words( get_the_excerpt( $id ), 12 ) ); ?></span></a></li>
		<?php endforeach; ?>
	</ul>
</section>
<?php else : ?>
<section class="pm-sec">
	<?php echo section_head( $a['judul'] ); ?>
	<ol class="pm-popular">
		<?php foreach ( $ids as $id ) : ?>
		<li><a href="<?php echo esc_url( (string) get_permalink( $id ) ); ?>"><?php echo esc_html( get_the_title( $id ) ); ?></a></li>
		<?php endforeach; ?>
	</ol>
</section>
	<?php
endif;
