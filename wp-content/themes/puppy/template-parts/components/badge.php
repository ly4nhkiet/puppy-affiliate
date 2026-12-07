<?php
/**
 * Component: Badge.
 *
 * Gọi:
 *
 * get_template_part( 'template-parts/components/badge', null, array(
 *     'text'    => 'Editor’s Highlight', // HTML từ RichText (lọc bằng wp_kses_post)
 *     'variant' => 'green',              // green | amber | amber-solid | neutral | dark
 *     'size'    => 'default',            // default | sm
 *     'pill'    => false,
 *     'dot'     => false,                // chấm tròn trang trí trước text
 *     'class'   => '',
 * ) );
 *
 * Class CSS: src/css/badges.css. Editor tương ứng: blocks/badge/index.js.
 *
 * @package puppy
 */

$puppy_args = wp_parse_args(
	$args ?? array(),
	array(
		'text'    => '',
		'variant' => 'green',
		'size'    => 'default',
		'pill'    => false,
		'dot'     => false,
		'class'   => '',
	)
);

if ( '' === trim( wp_strip_all_tags( (string) $puppy_args['text'] ) ) ) {
	return;
}

$puppy_variants = array(
	'green'       => '',
	'amber'       => 'badge-highlight',
	'amber-solid' => 'badge-highlight-solid',
	'neutral'     => 'badge-neutral',
	'dark'        => 'badge-dark',
);

$puppy_class = implode(
	' ',
	array_filter(
		array(
			'badge',
			$puppy_variants[ $puppy_args['variant'] ] ?? '',
			'sm' === $puppy_args['size'] ? 'badge-sm' : '',
			$puppy_args['pill'] ? 'badge-pill' : '',
			$puppy_args['class'],
		)
	)
);
?>
<span class="<?php echo esc_attr( $puppy_class ); ?>">
	<?php if ( $puppy_args['dot'] ) : ?>
		<span class="badge__dot" aria-hidden="true"></span>
	<?php endif; ?>
	<span><?php echo wp_kses_post( $puppy_args['text'] ); ?></span>
</span>
