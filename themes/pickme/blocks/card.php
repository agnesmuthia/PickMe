<?php
/** @var array<string, mixed> $a @var WP_Block $block */

declare(strict_types=1);

namespace PickMe\Theme;

defined( 'ABSPATH' ) || exit;

static $i = 0;
$post_id  = (int) ( $block->context['postId'] ?? 0 );
if ( $post_id ) {
	$product = PRODUCT === get_post_type( $post_id ) ? Product::find( $post_id ) : null;
	echo $product ? product_card( $product, $i, 'h2' ) : article_card( $post_id, $i, 'h2' );
	++$i;
}
