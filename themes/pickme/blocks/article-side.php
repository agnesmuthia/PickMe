<?php
/** @var array<string, mixed> $a @var WP_Block $block */

declare(strict_types=1);

namespace PickMe\Theme;

defined( 'ABSPATH' ) || exit;

$post_id = (int) ( $block->context['postId'] ?? get_queried_object_id() );
$items   = outline( do_blocks( (string) get_post_field( 'post_content', $post_id ) ) )['items'];
if ( count( $items ) < 3 ) {
	return;
}
?>
<nav class="pm-toc" aria-labelledby="pm-toc-title"><h2 id="pm-toc-title">Di halaman ini</h2><ol><?php foreach ( $items as $item ) { echo '<li><a href="#' . esc_attr( $item['id'] ) . '">' . esc_html( $item['text'] ) . '</a></li>'; } ?></ol></nav>
