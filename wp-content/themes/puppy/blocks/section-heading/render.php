<?php
/**
 * Render block puppy/section-heading (frontend).
 *
 * Dùng component template-parts/components/section-header.php.
 * Không có nền (trong suốt); màu chữ tiêu đề / mô tả / link là slug palette, rỗng = mặc định.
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
		'headingLevel'     => 2,
		'headerAlign'      => 'left',
		'showEyebrow'      => false,
		'eyebrow'          => '',
		'headingSize'      => 'default',
		'wide'             => false,
		'showDivider'      => false,
		'showHeading'      => true,
		'showDescription'  => true,
		'heading'          => '',
		'description'      => '',
		'showLink'         => false,
		'linkText'         => '',
		'linkUrl'          => '',
		'linkNewTab'       => false,
		'headingColor'     => '',
		'descriptionColor' => '',
		'linkColor'        => '',
	)
);

$puppy_eyebrow = $puppy_heading['showEyebrow'] ? trim( (string) $puppy_heading['eyebrow'] ) : '';
$puppy_title   = $puppy_heading['showHeading'] ? trim( (string) $puppy_heading['heading'] ) : '';
$puppy_desc    = $puppy_heading['showDescription'] ? trim( (string) $puppy_heading['description'] ) : '';
$puppy_link    = $puppy_heading['showLink'] ? trim( wp_strip_all_tags( (string) $puppy_heading['linkText'] ) ) : '';
$puppy_url     = $puppy_heading['showLink'] ? trim( (string) $puppy_heading['linkUrl'] ) : '';

if ( '' === $puppy_eyebrow && '' === $puppy_title && '' === $puppy_desc && ( '' === $puppy_link || '' === $puppy_url ) ) {
	return;
}

$puppy_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'block-section section-heading' . ( $puppy_heading['showDivider'] ? ' section-heading--divider' : '' ),
		'style' => puppy_block_section_style( $puppy_heading, false ),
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
				'eyebrow'           => $puppy_eyebrow,
				'heading'           => $puppy_title,
				'description'       => $puppy_desc,
				'level'             => $puppy_heading['headingLevel'],
				'align'             => $puppy_heading['headerAlign'],
				'size'              => 'sm' === $puppy_heading['headingSize'] ? 'sm' : 'default',
				'wide'              => (bool) $puppy_heading['wide'],
				'link_text'         => $puppy_link,
				'link_url'          => $puppy_url,
				'link_new_tab'      => ! empty( $puppy_heading['linkNewTab'] ),
				'heading_color'     => puppy_block_color_slug( (string) $puppy_heading['headingColor'], '' ),
				'description_color' => puppy_block_color_slug( (string) $puppy_heading['descriptionColor'], '' ),
				'link_color'        => puppy_block_color_slug( (string) $puppy_heading['linkColor'], '' ),
			)
		);
		?>
	</div>
</div>
