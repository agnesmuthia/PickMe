<?php
/** @var array<string, mixed> $a @var WP_Block $block */

declare(strict_types=1);

namespace PickMe\Theme;

defined( 'ABSPATH' ) || exit;

$post_id = (int) ( $block->context['postId'] ?? get_queried_object_id() );
$term    = first_category( $post_id );
$args    = array( 'posts_per_page' => 3, 'post__not_in' => array( $post_id ), 'fields' => 'ids', 'no_found_rows' => true );
if ( $term ) {
	$args['tax_query'] = array( array( 'taxonomy' => CATEGORY, 'terms' => $term->term_id ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
}
$ids = get_posts( $args );
if ( $ids ) {
	echo '<section class="pm-sec pm-sec--white">' . section_head( $a['judul'] ) . '<div class="pm-grid pm-grid--3">' . implode( '', array_map( article_card( ... ), $ids, array_keys( $ids ) ) ) . '</div></section>';
}
