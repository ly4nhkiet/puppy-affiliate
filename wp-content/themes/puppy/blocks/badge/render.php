<?php
/**
 * Render block puppy/badge (frontend).
 *
 * Mỗi badge render bằng component template-parts/components/badge.php.
 * Markup phải khớp với phần preview trong index.js.
 *
 * @package puppy
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (không dùng).
 * @var WP_Block $block      Block instance.
 */

$puppy_badge = wp_parse_args(
	$attributes,
	array(
		'variant'       => 'amber',
		'size'          => 'default',
		'pill'          => false,
		'dot'           => false,
		'align'         => 'left',
		'mobileAlign'   => 'left',
		'verticalAlign' => 'auto',
		'items'         => array(),
	)
);

$puppy_texts = array();
foreach ( (array) $puppy_badge['items'] as $puppy_item ) {
	$puppy_text = is_array( $puppy_item ) ? (string) ( $puppy_item['text'] ?? '' ) : '';
	if ( '' !== trim( wp_strip_all_tags( $puppy_text ) ) ) {
		$puppy_texts[] = $puppy_text;
	}
}

if ( ! $puppy_texts ) {
	return;
}

$puppy_align  = in_array( $puppy_badge['align'], array( 'center', 'right' ), true ) ? $puppy_badge['align'] : 'left';
// Căn ngang trên mobile (< 768px): mặc định trái; "inherit" = như desktop.
$puppy_malign = in_array( $puppy_badge['mobileAlign'], array( 'left', 'center', 'right' ), true ) ? $puppy_badge['mobileAlign'] : '';
$puppy_valign = in_array( $puppy_badge['verticalAlign'], array( 'top', 'center', 'bottom' ), true ) ? $puppy_badge['verticalAlign'] : 'auto';

$puppy_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'badge-group badge-group--' . $puppy_align . ( '' !== $puppy_malign ? ' badge-group--m-' . $puppy_malign : '' ) . ( 'auto' !== $puppy_valign ? ' badge-group--v-' . $puppy_valign : '' ),
	)
);
?>
<div <?php echo $puppy_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() đã escape. ?>>
	<?php
	foreach ( $puppy_texts as $puppy_text ) {
		get_template_part(
			'template-parts/components/badge',
			null,
			array(
				'text'    => $puppy_text,
				'variant' => $puppy_badge['variant'],
				'size'    => $puppy_badge['size'],
				'pill'    => (bool) $puppy_badge['pill'],
				'dot'     => (bool) $puppy_badge['dot'],
			)
		);
	}
	?>
</div>
