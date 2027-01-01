<?php
/** @var array<string, mixed> $a @var WP_Block $block */

declare(strict_types=1);

namespace PickMe\Theme;

defined( 'ABSPATH' ) || exit;

$points = array(
	array( 'Harga selalu ada tanggalnya', 'Kamu tahu kapan harga terakhir kami cek, jadi tidak tertipu harga lama.' ),
	array( 'Yang belum pasti kami tandai', 'Spesifikasi tanpa sumber ditulis “Belum diverifikasi”, tidak ditebak.' ),
	array( 'Kami juga bilang kapan melewatinya', 'Kamu akan menemukan “Lewati kalau” di samping “Pilih kalau”, bukan hanya pujian.' ),
	array( 'Pilihan sesuai kebutuhanmu', 'Kamu melihat produk ini cocok untuk siapa, jadi tidak perlu menebak sendiri.' ),
);
?>
<section class="pm-sec pm-sec--teal pm-split">
	<div><h2 class="pm-h2"><?php echo esc_html( $a['judul'] ); ?></h2></div>
	<ul class="pm-promise"><?php foreach ( $points as [ $title, $text ] ) { echo '<li>' . dot() . '<div><h3>' . esc_html( $title ) . '</h3><p>' . esc_html( $text ) . '</p></div></li>'; } ?></ul>
</section>
