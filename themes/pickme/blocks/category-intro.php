<?php
/** @var array<string, mixed> $a @var WP_Block $block */

declare(strict_types=1);

namespace PickMe\Theme;

defined( 'ABSPATH' ) || exit;

$term = get_queried_object();
if ( ! $term instanceof \WP_Term ) {
	return;
}
$image    = (int) get_term_meta( $term->term_id, 'pickme_image_id', true );
$children = child_categories( $term );
?>
<section class="pm-sec pm-sec--navy pm-cathead">
	<div>
		<h1 class="pm-h1"><?php echo esc_html( $term->name ); ?></h1>
		<?php echo '' !== $term->description ? '<p class="pm-lead">' . esc_html( $term->description ) . '</p>' : ''; ?>
		<?php if ( $children ) : ?>
		<ul class="pm-chips"><?php foreach ( $children as $child ) { echo '<li><a href="' . esc_url( (string) get_term_link( $child ) ) . '">' . esc_html( $child->name ) . '</a></li>'; } ?></ul>
		<?php endif; ?>
	</div>
	<?php echo $image ? '<div class="pm-cathead__img">' . wp_get_attachment_image( $image, 'medium_large' ) . '</div>' : ''; ?>
</section>
