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
		'variant'         => 'stone',
		'border'          => 'bar',
		'rounded'         => false,
		'size'            => 'default',
		'showIcon'        => false,
		'showLabel'       => true,
		'label'           => '',
		'text'            => '',
		'showTitle'       => false,
		'title'           => '',
		'titleStyle'      => 'heading',
		'titleTag'        => 'p',
		'showText'        => true,
		'showList'        => false,
		'items'           => array(),
		'showButton'      => false,
		'buttonText'      => '',
		'buttonUrl'       => '',
		'buttonVariant'   => 'primary',
		'buttonSize'      => 'md',
		'buttonNewTab'    => false,
		'buttonSponsored' => false,
		'buttonArrow'     => false,
		'showLinks'       => false,
		'links'           => array(),
	)
);

// Nhãn + nội dung chỉ hiện khi bật "Nội dung"; component bỏ qua phần rỗng và không render nếu rỗng hết.
$puppy_label = $puppy_notice['showText'] && $puppy_notice['showLabel'] ? (string) $puppy_notice['label'] : '';
$puppy_text  = $puppy_notice['showText'] ? (string) $puppy_notice['text'] : '';
$puppy_title = $puppy_notice['showTitle'] ? (string) $puppy_notice['title'] : '';
$puppy_items = $puppy_notice['showList'] ? array_map( 'strval', (array) $puppy_notice['items'] ) : array();

// Button: cần cả text và URL.
$puppy_button      = array();
$puppy_button_text = trim( wp_strip_all_tags( (string) $puppy_notice['buttonText'] ) );
if ( $puppy_notice['showButton'] && '' !== $puppy_button_text && '' !== trim( (string) $puppy_notice['buttonUrl'] ) ) {
	$puppy_button = array(
		'text'       => $puppy_button_text,
		'url'        => (string) $puppy_notice['buttonUrl'],
		'variant'    => in_array( $puppy_notice['buttonVariant'], array( 'secondary', 'white' ), true ) ? $puppy_notice['buttonVariant'] : 'primary',
		'size'       => in_array( $puppy_notice['buttonSize'], array( 'default', 'md', 'sm' ), true ) ? $puppy_notice['buttonSize'] : 'md',
		'new_tab'    => (bool) $puppy_notice['buttonNewTab'],
		'rel'        => $puppy_notice['buttonSponsored'] ? 'sponsored' : '',
		'icon'       => $puppy_notice['buttonArrow'] ? 'arrow-right' : '',
		/* translators: %s: button text. */
		'aria_label' => $puppy_notice['buttonNewTab'] ? sprintf( __( '%s (opens in a new tab)', 'puppy' ), $puppy_button_text ) : '',
	);
}

// Hàng link CTA: cần cả text và URL.
$puppy_links = array();
if ( $puppy_notice['showLinks'] ) {
	foreach ( (array) $puppy_notice['links'] as $puppy_link ) {
		$puppy_link_text = trim( wp_strip_all_tags( (string) ( $puppy_link['text'] ?? '' ) ) );
		$puppy_link_url  = trim( (string) ( $puppy_link['url'] ?? '' ) );
		if ( '' !== $puppy_link_text && '' !== $puppy_link_url ) {
			$puppy_links[] = array(
				'text'    => $puppy_link_text,
				'url'     => $puppy_link_url,
				'new_tab' => ! empty( $puppy_link['newTab'] ),
			);
		}
	}
}

if ( ! $puppy_button && ! $puppy_links && '' === trim( wp_strip_all_tags( $puppy_label . $puppy_text . $puppy_title . implode( '', $puppy_items ) ) ) ) {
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
			'button'      => $puppy_button,
			'links'       => $puppy_links,
			'variant'     => $puppy_notice['variant'],
			'border'      => $puppy_notice['border'],
			'rounded'     => (bool) $puppy_notice['rounded'],
			'size'        => $puppy_notice['size'],
			'icon'        => (bool) $puppy_notice['showIcon'],
		)
	);
	?>
</div>
