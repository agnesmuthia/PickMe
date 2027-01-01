<?php
/** @var array<string, mixed> $a @var WP_Block $block */

declare(strict_types=1);

namespace PickMe\Theme;

defined( 'ABSPATH' ) || exit;

// Artikel yang sudah memakai blok keterangan dari plugin tidak menampilkannya dua kali.
if ( has_block( 'pickme/disclosure', (int) ( $block->context['postId'] ?? 0 ) ) ) {
	return;
}
?>
<p class="pm-disclosure"><?php echo esc_html( disclosure() ); ?></p>
