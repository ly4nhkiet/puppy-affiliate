<?php
/**
 * Render block puppy/page-menu (frontend).
 *
 * Mục lấy từ puppy_get_page_menu_items() (inc/page-menu.php); render bằng component
 * template-parts/components/page-menu.php. Markup phải khớp preview trong index.js.
 *
 * @package puppy
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (không dùng).
 * @var WP_Block $block      Block instance.
 */

$puppy_page_menu = wp_parse_args(
	$attributes,
	array(
		'menuId'    => 0,
		'showLabel' => true,
		'label'     => 'Information Pages',
		'sticky'    => true,
	)
);

$puppy_current = is_singular() ? get_queried_object_id() : (int) ( $block->context['postId'] ?? 0 );
$puppy_items   = puppy_get_page_menu_items( $puppy_page_menu['menuId'], $puppy_current );

if ( ! $puppy_items ) {
	return;
}

$puppy_wrapper = get_block_wrapper_attributes( array( 'class' => 'page-menu-block' . ( $puppy_page_menu['sticky'] ? ' page-menu-block--sticky' : '' ) ) );
?>
<div <?php echo $puppy_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() đã escape. ?>>
	<?php
	get_template_part(
		'template-parts/components/page-menu',
		null,
		array(
			'label'  => $puppy_page_menu['showLabel'] ? wp_strip_all_tags( (string) $puppy_page_menu['label'] ) : '',
			'items'  => $puppy_items,
			'id'     => wp_unique_id( 'page-menu-' ),
		)
	);
	?>
</div>
