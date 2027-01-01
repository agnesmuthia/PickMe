<?php
/** @var array<string, mixed> $a @var WP_Block $block */

declare(strict_types=1);

namespace PickMe\Theme;

defined( 'ABSPATH' ) || exit;

$terms = active_categories();
if ( ! $terms ) {
	if ( ! is_front_page() ) {
		echo '<section class="pm-sec"><h1 class="pm-h1">' . esc_html( $a['judul'] ) . '</h1><p class="pm-lead">Kategori sedang disiapkan.</p></section>';
	}
	echo editor_hint( 'Kategori belum ada', 'Aktifkan plugin Pickme Core dan pilih kategori yang ingin ditampilkan.' );
	return;
}
$home = is_front_page();
?>
<section class="pm-sec">
	<?php echo $home ? section_head( $a['judul'], '', 'Lihat semua kategori', page_url( 'kategori' ) ) : '<h1 class="pm-h1">' . esc_html( $a['judul'] ) . '</h1>'; ?>
	<ul class="pm-cats<?php echo $home ? '' : ' pm-cats--all'; ?>">
		<?php
		foreach ( $terms as $i => $term ) :
			$children = array_slice( wp_list_pluck( child_categories( $term ), 'name' ), 0, 4 );
			$soon     = is_coming_soon( $term );
			$text     = $children ? implode( ', ', $children ) : $term->description;
			?>
		<li<?php echo $soon ? ' class="is-soon"' : ''; ?>><a href="<?php echo esc_url( (string) get_term_link( $term ) ); ?>"><span class="pm-cats__icon pm-tone-<?php echo tone( $i ); ?>"><?php echo category_icon( $term ); ?></span><span><span class="pm-cats__name"><?php echo esc_html( $term->name ); ?></span><?php echo $soon ? '<span class="pm-soon">Segera hadir</span>' : ''; ?><?php echo '' !== $text ? '<span class="pm-cats__text">' . esc_html( wp_trim_words( $text, 8 ) ) . '</span>' : ''; ?></span></a></li>
		<?php endforeach; ?>
	</ul>
</section>
