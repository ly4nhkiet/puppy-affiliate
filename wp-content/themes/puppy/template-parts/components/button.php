<?php
/**
 * Component: Button.
 *
 * Gọi:
 * get_template_part( 'template-parts/components/button', null, array(
 *     'text'    => 'Explore Courses',
 *     'url'     => '/courses/',
 *     'variant' => 'primary',   // primary | secondary
 *     'size'    => 'default',   // default | md | sm
 *     'pill'    => false,
 *     'new_tab' => false,
 *     'class'   => '',
 *     'icon'    => '',          // '' | arrow-right (icon sau text)
 * ) );
 *
 * Có `url` → render <a>, không có → render <button type="button">.
 *
 * @package puppy
 */

$puppy_args = wp_parse_args(
	$args ?? array(),
	array(
		'text'    => '',
		'url'     => '',
		'variant' => 'primary',
		'size'    => 'default',
		'pill'    => false,
		'new_tab' => false,
		'class'   => '',
		'icon'    => '',
	)
);

if ( '' === trim( (string) $puppy_args['text'] ) ) {
	return;
}

$puppy_variants = array(
	'primary'   => 'btn-primary',
	'secondary' => 'btn-secondary',
);
$puppy_sizes    = array(
	'default' => '',
	'md'      => 'btn-md',
	'sm'      => 'btn-sm',
);

$puppy_classes = array_filter(
	array(
		'btn',
		$puppy_variants[ $puppy_args['variant'] ] ?? $puppy_variants['primary'],
		$puppy_sizes[ $puppy_args['size'] ] ?? '',
		$puppy_args['pill'] ? 'btn-pill' : '',
		$puppy_args['class'],
	)
);
$puppy_class   = implode( ' ', $puppy_classes );

$puppy_icons = array(
	'arrow-right' => '<svg class="btn__icon" width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 8h10M9 4l4 4-4 4"/></svg>',
);
$puppy_icon  = $puppy_icons[ $puppy_args['icon'] ] ?? '';
$puppy_label = esc_html( $puppy_args['text'] ) . $puppy_icon;

if ( $puppy_args['url'] ) :
	?>
	<a
		class="<?php echo esc_attr( $puppy_class ); ?>"
		href="<?php echo esc_url( $puppy_args['url'] ); ?>"
		<?php if ( $puppy_args['new_tab'] ) : ?>
			target="_blank" rel="noopener"
		<?php endif; ?>
	><?php echo $puppy_label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text đã escape, icon là SVG tĩnh. ?></a>
	<?php
else :
	?>
	<button type="button" class="<?php echo esc_attr( $puppy_class ); ?>"><?php echo $puppy_label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text đã escape, icon là SVG tĩnh. ?></button>
	<?php
endif;
