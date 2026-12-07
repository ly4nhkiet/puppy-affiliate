<?php
/**
 * Render block puppy/button (frontend).
 *
 * Mỗi button render bằng component template-parts/components/button.php (class btn của design system).
 * Button thiếu text hoặc URL bị bỏ qua (editor có cảnh báo).
 * Markup phải khớp với phần preview trong index.js.
 *
 * @package puppy
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (không dùng).
 * @var WP_Block $block      Block instance.
 */

$puppy_btn = wp_parse_args(
	$attributes,
	array(
		'size'            => 'md',
		'pill'            => false,
		'align'           => 'left',
		'fullWidthMobile' => false,
		'items'           => array(),
	)
);

$puppy_items = array_values(
	array_filter(
		(array) $puppy_btn['items'],
		static function ( $item ) {
			return is_array( $item )
				&& '' !== trim( wp_strip_all_tags( (string) ( $item['text'] ?? '' ) ) )
				&& '' !== trim( (string) ( $item['url'] ?? '' ) );
		}
	)
);

if ( ! $puppy_items ) {
	return;
}

$puppy_size  = in_array( $puppy_btn['size'], array( 'default', 'md', 'sm' ), true ) ? $puppy_btn['size'] : 'md';
$puppy_align = in_array( $puppy_btn['align'], array( 'center', 'right' ), true ) ? $puppy_btn['align'] : 'left';

$puppy_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'button-group button-group--' . $puppy_align . ( $puppy_btn['fullWidthMobile'] ? ' button-group--full-mobile' : '' ),
	)
);
?>
<div <?php echo $puppy_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() đã escape. ?>>
	<?php
	foreach ( $puppy_items as $puppy_item ) {
		$puppy_text = trim( wp_strip_all_tags( (string) $puppy_item['text'] ) );
		// primary | secondary | white (secondary nền trắng). Bản cũ lưu secondary + filled → white.
		$puppy_variant = in_array( $puppy_item['variant'] ?? '', array( 'secondary', 'white' ), true ) ? $puppy_item['variant'] : 'primary';
		if ( 'secondary' === $puppy_variant && ! empty( $puppy_item['filled'] ) ) {
			$puppy_variant = 'white';
		}
		$puppy_new_tab = ! empty( $puppy_item['newTab'] );

		get_template_part(
			'template-parts/components/button',
			null,
			array(
				'text'       => $puppy_text,
				'url'        => (string) $puppy_item['url'],
				'variant'    => $puppy_variant,
				'size'       => $puppy_size,
				'pill'       => (bool) $puppy_btn['pill'],
				'new_tab'    => $puppy_new_tab,
				'icon'       => ! empty( $puppy_item['arrow'] ) ? 'arrow-right' : '',
				'rel'        => ! empty( $puppy_item['sponsored'] ) ? 'sponsored' : '',
				/* translators: %s: button text. */
				'aria_label' => $puppy_new_tab ? sprintf( __( '%s (opens in a new tab)', 'puppy' ), $puppy_text ) : '',
			)
		);
	}
	?>
</div>
