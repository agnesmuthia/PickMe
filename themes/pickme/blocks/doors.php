<?php
/** @var array<string, mixed> $a @var WP_Block $block */

declare(strict_types=1);

namespace PickMe\Theme;

defined( 'ABSPATH' ) || exit;

$blog  = page_url( 'blog' );
$doors = array(
	array( 'Bandingkan produk', 'Lihat 2 sampai 4 produk berdampingan, termasuk kekurangannya.', 'Mulai bandingkan', compare_url(), 'foto-meja' ),
	array( 'Panduan belanja', 'Istilah teknis dijelaskan dengan bahasa sehari-hari.', 'Baca panduan', format_url( 'panduan' ) ?: $blog, 'foto-memasak' ),
	array( 'Belanja sesuai anggaran', 'Mulai dari dana yang kamu punya, bukan dari merek.', 'Lihat pilihan hemat', format_url( 'anggaran' ) ?: $blog, 'foto-dapur-kos' ),
);
?>
<section class="pm-sec">
	<?php echo section_head( $a['judul'] ); ?>
	<ul class="pm-doors">
		<?php foreach ( $doors as [ $title, $text, $action, $url, $photo ] ) : ?>
		<li><img src="<?php echo asset( "img/$photo.webp" ); ?>" width="788" height="1000" alt="" loading="lazy"><div><h3><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $title ); ?></a></h3><p><?php echo esc_html( $text ); ?></p><span class="pm-doors__go" aria-hidden="true"><?php echo esc_html( $action ) . ' ' . icon( 'arrow', 18 ); ?></span></div></li>
		<?php endforeach; ?>
	</ul>
</section>
