<?php
/**
 * Render block puppy/author-box (frontend).
 *
 * Dùng component template-parts/components/author-box.php (cùng hộp tác giả cuối bài), dữ liệu nhập tay.
 * Markup phải khớp phần preview trong index.js. Style: src/css/author-box.css.
 *
 * @package puppy
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (không dùng).
 * @var WP_Block $block      Block instance.
 */

$puppy_box = wp_parse_args(
	$attributes,
	array(
		'variant'      => 'card',
		'nameTag'      => 'h3',
		'name'         => '',
		'showHeadline' => true,
		'headline'     => '',
		'showBio'      => true,
		'bio'          => '',
		'imageId'      => 0,
		'imageUrl'     => '',
		'imageAlt'     => '',
		'showTags'     => true,
		'tags'         => array(),
		'showLink'     => false,
		'linkText'     => '',
		'linkUrl'      => '',
	)
);

$puppy_name = trim( wp_strip_all_tags( (string) $puppy_box['name'] ) );

if ( '' === $puppy_name ) {
	return;
}

$puppy_avatar = puppy_block_item_image( $puppy_box, 'author-box__photo', '9.5rem', 'medium' );
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'author-box-block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() đã escape. ?>>
	<?php
	get_template_part(
		'template-parts/components/author-box',
		null,
		array(
			'name'        => $puppy_name,
			'initials'    => puppy_get_initials( $puppy_name ),
			'avatar'      => $puppy_avatar,
			'headline'    => $puppy_box['showHeadline'] ? trim( (string) $puppy_box['headline'] ) : '',
			'bio'         => $puppy_box['showBio'] ? trim( (string) $puppy_box['bio'] ) : '',
			'link_text'   => $puppy_box['showLink'] ? trim( wp_strip_all_tags( (string) $puppy_box['linkText'] ) ) : '',
			'link_url'    => $puppy_box['showLink'] ? trim( (string) $puppy_box['linkUrl'] ) : '',
			'heading_id'  => wp_unique_id( 'author-box-' ),
			'heading_tag' => $puppy_box['nameTag'],
			'sr_prefix'   => '',
			'variant'     => 'default' === $puppy_box['variant'] ? 'default' : 'card',
			'tags'        => $puppy_box['showTags'] ? (array) $puppy_box['tags'] : array(),
		)
	);
	?>
</div>
