<?php
/**
 * Render block puppy/notice-bar (frontend).
 *
 * Dùng component template-parts/components/notice.php. Markup phải khớp với phần preview trong index.js.
 *
 * @package puppy
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (không dùng).
 * @var WP_Block $block      Block instance.
 */

$puppy_notice = wp_parse_args(
	$attributes,
	array(
		'variant'   => 'stone',
		'border'    => 'bar',
		'rounded'   => false,
		'size'      => 'default',
		'showIcon'  => false,
		'showLabel' => true,
		'label'     => '',
		'text'      => '',
	)
);

$puppy_label = $puppy_notice['showLabel'] ? (string) $puppy_notice['label'] : '';

if ( '' === trim( wp_strip_all_tags( $puppy_label . $puppy_notice['text'] ) ) ) {
	return;
}

$puppy_wrapper = get_block_wrapper_attributes( array( 'class' => 'notice-bar' ) );
?>
<div <?php echo $puppy_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() đã escape. ?>>
	<?php
	get_template_part(
		'template-parts/components/notice',
		null,
		array(
			'label'   => $puppy_label,
			'text'    => $puppy_notice['text'],
			'variant' => $puppy_notice['variant'],
			'border'  => $puppy_notice['border'],
			'rounded' => (bool) $puppy_notice['rounded'],
			'size'    => $puppy_notice['size'],
			'icon'    => (bool) $puppy_notice['showIcon'],
		)
	);
	?>
</div>
