<?php
/**
 * Component: Section header (tiêu đề + mô tả đầu section).
 *
 * Dùng trong render.php của block (puppy/problem…) và block độc lập puppy/section-heading.
 * Editor tương ứng: puppyBlockEditor.SectionHeader (blocks/shared/editor.js).
 *
 * get_template_part( 'template-parts/components/section-header', null, array(
 *     'heading'     => 'Sound Familiar? …',   // HTML từ RichText
 *     'description' => 'Select the exact…',   // HTML từ RichText
 *     'level'       => 2,                     // 2 | 3
 *     'align'       => 'left',                // left | center
 *     'class'       => '',
 * ) );
 *
 * @package puppy
 */

$puppy_args = wp_parse_args(
	$args ?? array(),
	array(
		'heading'     => '',
		'description' => '',
		'level'       => 2,
		'align'       => 'left',
		'class'       => '',
	)
);

$puppy_heading     = trim( (string) $puppy_args['heading'] );
$puppy_description = trim( (string) $puppy_args['description'] );

if ( '' === $puppy_heading && '' === $puppy_description ) {
	return;
}

$puppy_tag     = 3 === (int) $puppy_args['level'] ? 'h3' : 'h2';
$puppy_classes = array_filter(
	array(
		'block-section__header',
		'center' === $puppy_args['align'] ? 'block-section__header--center' : '',
		$puppy_args['class'],
	)
);
?>
<div class="<?php echo esc_attr( implode( ' ', $puppy_classes ) ); ?>">
	<?php if ( '' !== $puppy_heading ) : ?>
		<<?php echo esc_html( $puppy_tag ); ?> class="block-section__title"><?php echo wp_kses_post( $puppy_heading ); ?></<?php echo esc_html( $puppy_tag ); ?>>
	<?php endif; ?>
	<?php if ( '' !== $puppy_description ) : ?>
		<p class="block-section__desc"><?php echo wp_kses_post( $puppy_description ); ?></p>
	<?php endif; ?>
</div>
