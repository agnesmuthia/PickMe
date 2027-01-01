<?php
/** @var array<string, mixed> $a @var WP_Block $block */

declare(strict_types=1);

namespace PickMe\Theme;

defined( 'ABSPATH' ) || exit;

$explore = array_filter(
	array(
		'Semua kategori'  => page_url( 'kategori' ),
		'Perbandingan'    => page_url( 'perbandingan' ),
		'Rekomendasi'     => format_url( 'rekomendasi' ),
		'Panduan Belanja' => format_url( 'panduan' ),
		'Blog'            => page_url( 'blog' ),
	)
);
$about   = array( 'Tentang Kami' => page_url( 'tentang-kami' ) );
foreach ( array( 'cara-kami-menilai', 'kontak' ) as $slug ) {
	$page = get_page_by_path( $slug );
	if ( $page && 'publish' === $page->post_status ) {
		$about[ get_the_title( $page ) ] = (string) get_permalink( $page );
	}
}
if ( '' !== get_privacy_policy_url() ) {
	$about['Kebijakan privasi'] = get_privacy_policy_url();
}
?>
<div class="pm-footer">
	<div class="pm-footer__cols">
		<div><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo asset( 'img/logo-horizontal-gelap.svg' ); ?>" width="166" height="60" alt="PickMe, ke beranda" loading="lazy"></a><p>Rekomendasi, perbandingan, dan panduan belanja untuk membantu kamu memilih sesuai kebutuhan dan anggaran.</p></div>
		<?php foreach ( array( 'Jelajahi' => $explore, 'PickMe' => $about ) as $title => $links ) : ?>
		<nav aria-label="<?php echo esc_attr( $title ); ?>"><p class="pm-footer__title"><?php echo esc_html( $title ); ?></p><ul><?php foreach ( $links as $label => $url ) { echo '<li><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li>'; } ?></ul></nav>
		<?php endforeach; ?>
		<div><p class="pm-footer__title">Belanja lebih yakin</p><p>Bandingkan pilihan berdampingan, baca produk ini cocok untuk siapa dan kapan sebaiknya dilewati, lalu lihat kapan harganya terakhir dicek.</p></div>
	</div>
	<div class="pm-footer__end"><p>Find Better. Choose Smarter.</p><p class="pm-footer__fine">Sebagian tombol adalah tautan afiliasi. Kami bisa menerima komisi tanpa biaya tambahan untukmu.</p></div>
</div>
