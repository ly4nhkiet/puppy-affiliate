<?php
/**
 * Render block puppy/breadcrumb (frontend).
 *
 * Mục lấy từ puppy_get_block_breadcrumbs() (inc/breadcrumb.php): Home / trang cha… / trang hiện tại.
 * Render bằng component template-parts/components/breadcrumb.php; markup phải khớp preview trong index.js.
 *
 * @package puppy
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (không dùng).
 * @var WP_Block $block      Block instance.
 */

$puppy_breadcrumb = wp_parse_args(
	$attributes,
	array(
		'homeLabel' => 'Home',
		'align'     => 'left',
	)
);

$puppy_post_id = 0;
if ( is_singular() ) {
	$puppy_post_id = get_queried_object_id();
} elseif ( isset( $block->context['postId'] ) ) {
	$puppy_post_id = (int) $block->context['postId'];
}

$puppy_items = puppy_get_block_breadcrumbs( $puppy_post_id, (string) $puppy_breadcrumb['homeLabel'] );

if ( ! $puppy_items ) {
	return;
}

$puppy_align = in_array( $puppy_breadcrumb['align'], array( 'center', 'right' ), true ) ? $puppy_breadcrumb['align'] : 'left';

$puppy_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'breadcrumb-block breadcrumb-block--' . $puppy_align,
	)
);
?>
<div <?php echo $puppy_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() đã escape. ?>>
	<?php
	get_template_part(
		'template-parts/components/breadcrumb',
		null,
		array( 'items' => $puppy_items )
	);
	?>
</div>
