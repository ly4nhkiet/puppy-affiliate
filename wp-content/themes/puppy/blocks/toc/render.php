<?php
/**
 * Render block puppy/toc (frontend).
 *
 * Dùng component template-parts/components/toc.php (cùng mục lục bài viết) + JS src/js/components/toc.js
 * (đánh dấu mục đang đọc, thu gọn dưới lg). Mục = { text, anchor }; anchor là HTML anchor của block đích.
 * Markup phải khớp phần preview trong index.js. Style: src/css/toc.css + src/css/blocks/toc.css.
 *
 * @package puppy
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (không dùng).
 * @var WP_Block $block      Block instance.
 */

$puppy_toc = wp_parse_args(
	$attributes,
	array(
		'title'    => '',
		'numbered' => true,
		'frame'    => 'card',
		'items'    => array(),
	)
);

$puppy_items = array();
foreach ( (array) $puppy_toc['items'] as $puppy_item ) {
	$puppy_text   = is_array( $puppy_item ) ? trim( wp_strip_all_tags( (string) ( $puppy_item['text'] ?? '' ) ) ) : '';
	$puppy_anchor = is_array( $puppy_item ) ? ltrim( trim( (string) ( $puppy_item['anchor'] ?? '' ) ), '#' ) : '';

	if ( '' !== $puppy_text && '' !== $puppy_anchor ) {
		$puppy_items[] = array(
			'id'    => $puppy_anchor,
			'text'  => $puppy_text,
			'level' => 2,
		);
	}
}

if ( ! $puppy_items ) {
	return;
}

$puppy_wrapper = get_block_wrapper_attributes( array( 'class' => 'toc-block' . ( 'plain' === $puppy_toc['frame'] ? '' : ' toc-block--card' ) ) );
?>
<div <?php echo $puppy_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() đã escape. ?>>
	<?php
	get_template_part(
		'template-parts/components/toc',
		null,
		array(
			'title'    => trim( wp_strip_all_tags( (string) $puppy_toc['title'] ) ),
			'items'    => $puppy_items,
			'numbered' => (bool) $puppy_toc['numbered'],
			'id'       => wp_unique_id( 'page-toc-' ),
		)
	);
	?>
</div>
