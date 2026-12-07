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
		'variant'    => 'stone',
		'border'     => 'bar',
		'rounded'    => false,
		'size'       => 'default',
		'showIcon'   => false,
		'showLabel'  => true,
		'label'      => '',
		'text'       => '',
		'showTitle'  => false,
		'title'      => '',
		'titleStyle' => 'heading',
		'titleTag'   => 'p',
		'showText'   => true,
		'showList'   => false,
		'items'      => array(),
	)
);

// Nhãn + nội dung chỉ hiện khi bật "Nội dung"; component bỏ qua phần rỗng và không render nếu rỗng hết.
$puppy_label = $puppy_notice['showText'] && $puppy_notice['showLabel'] ? (string) $puppy_notice['label'] : '';
$puppy_text  = $puppy_notice['showText'] ? (string) $puppy_notice['text'] : '';
$puppy_title = $puppy_notice['showTitle'] ? (string) $puppy_notice['title'] : '';
$puppy_items = $puppy_notice['showList'] ? array_map( 'strval', (array) $puppy_notice['items'] ) : array();

if ( '' === trim( wp_strip_all_tags( $puppy_label . $puppy_text . $puppy_title . implode( '', $puppy_items ) ) ) ) {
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
			'label'       => $puppy_label,
			'text'        => $puppy_text,
			'title'       => $puppy_title,
			'title_style' => $puppy_notice['titleStyle'],
			'title_tag'   => $puppy_notice['titleTag'],
			'items'       => $puppy_items,
			'variant'     => $puppy_notice['variant'],
			'border'      => $puppy_notice['border'],
			'rounded'     => (bool) $puppy_notice['rounded'],
			'size'        => $puppy_notice['size'],
			'icon'        => (bool) $puppy_notice['showIcon'],
		)
	);
	?>
</div>
