<?php
/**
 * Render block puppy/section-heading (frontend).
 *
 * Dùng component template-parts/components/section-header.php.
 *
 * @package puppy
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (không dùng).
 * @var WP_Block $block      Block instance.
 */

$puppy_heading = wp_parse_args(
	$attributes,
	array(
		'headingLevel'    => 2,
		'headerAlign'     => 'left',
		'showHeading'     => true,
		'showDescription' => true,
		'heading'         => '',
		'description'     => '',
	)
);

$puppy_title = $puppy_heading['showHeading'] ? trim( (string) $puppy_heading['heading'] ) : '';
$puppy_desc  = $puppy_heading['showDescription'] ? trim( (string) $puppy_heading['description'] ) : '';

if ( '' === $puppy_title && '' === $puppy_desc ) {
	return;
}

$puppy_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'block-section section-heading',
		'style' => puppy_block_section_style( $puppy_heading, 'paper-white' ),
	)
);
?>
<div <?php echo $puppy_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() đã escape. ?>>
	<div class="site-container">
		<?php
		get_template_part(
			'template-parts/components/section-header',
			null,
			array(
				'heading'     => $puppy_title,
				'description' => $puppy_desc,
				'level'       => $puppy_heading['headingLevel'],
				'align'       => $puppy_heading['headerAlign'],
			)
		);
		?>
	</div>
</div>
