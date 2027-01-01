<?php
/** @var array<string, mixed> $a @var WP_Block $block */

declare(strict_types=1);

namespace PickMe\Theme;

defined( 'ABSPATH' ) || exit;

$action = esc_url( $a['action'], array( 'https' ) );
if ( '' === $action ) {
	echo editor_hint( 'Newsletter belum terhubung', 'Isi alamat form dari layanan emailmu di Site Editor. Sebelum itu pengunjung tidak melihat bagian ini.' );
	return;
}
$id = wp_unique_id( 'pm-email-' );
?>
<section class="pm-sec pm-sec--blue pm-split pm-news">
	<div><h2 class="pm-h2"><?php echo esc_html( $a['judul'] ); ?></h2><p>Rekomendasi dan panduan baru. Kamu bisa berhenti berlangganan kapan saja.</p></div>
	<form class="pm-search" method="post" action="<?php echo $action; ?>"><label for="<?php echo esc_attr( $id ); ?>">Alamat email</label><input id="<?php echo esc_attr( $id ); ?>" type="email" name="<?php echo esc_attr( $a['kolom'] ?: 'email' ); ?>" autocomplete="email" placeholder="nama@email.com" required><button class="pm-btn pm-btn--navy" type="submit">Berlangganan</button></form>
</section>
