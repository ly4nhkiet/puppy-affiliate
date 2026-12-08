<?php
/**
 * Component: Button.
 *
 * Gọi:
 * get_template_part( 'template-parts/components/button', null, array(
 *     'text'    => 'Explore Courses',
 *     'url'     => '/courses/',
 *     'variant' => 'primary',   // primary | secondary | white (secondary nền trắng, dùng trên nền màu)
 *     'size'    => 'default',   // default | md | sm
 *     'pill'    => false,
 *     'new_tab' => false,
 *     'class'   => '',
 *     'icon'    => '',          // '' | arrow-right (icon sau text)
 *     'aria_label' => '',       // nhãn đầy đủ cho trình đọc màn hình (phải chứa text hiển thị)
 *     'rel'        => '',       // thêm vào rel của link, ví dụ 'sponsored'
 *     'type'       => 'button', // button | submit — chỉ dùng khi không có url (render <button>)
 * ) );
 *
 * Có `url` → render <a>, không có → render <button type="button|submit">.
 *
 * @package puppy
 */

$puppy_args = wp_parse_args(
	$args ?? array(),
	array(
		'text'       => '',
		'url'        => '',
		'variant'    => 'primary',
		'size'       => 'default',
		'pill'       => false,
		'new_tab'    => false,
		'class'      => '',
		'icon'       => '',
		'aria_label' => '',
		'rel'        => '',
		'type'       => 'button',
	)
);

if ( '' === trim( (string) $puppy_args['text'] ) ) {
	return;
}

$puppy_variants = array(
	'primary'   => 'btn-primary',
	'secondary' => 'btn-secondary',
	'white'     => 'btn-secondary btn-filled',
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

$puppy_rel = preg_split( '/\s+/', trim( (string) $puppy_args['rel'] ), -1, PREG_SPLIT_NO_EMPTY );
if ( $puppy_args['new_tab'] ) {
	$puppy_rel[] = 'noopener';
}
$puppy_rel = implode( ' ', array_unique( $puppy_rel ) );

if ( $puppy_args['url'] ) :
	?>
	<a
		class="<?php echo esc_attr( $puppy_class ); ?>"
		href="<?php echo esc_url( $puppy_args['url'] ); ?>"
		<?php if ( $puppy_args['new_tab'] ) : ?>
			target="_blank"
		<?php endif; ?>
		<?php if ( $puppy_rel ) : ?>
			rel="<?php echo esc_attr( $puppy_rel ); ?>"
		<?php endif; ?>
		<?php if ( $puppy_args['aria_label'] ) : ?>
			aria-label="<?php echo esc_attr( $puppy_args['aria_label'] ); ?>"
		<?php endif; ?>
	><?php echo $puppy_label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text đã escape, icon là SVG tĩnh. ?></a>
	<?php
else :
	?>
	<button type="<?php echo 'submit' === $puppy_args['type'] ? 'submit' : 'button'; ?>" class="<?php echo esc_attr( $puppy_class ); ?>"><?php echo $puppy_label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text đã escape, icon là SVG tĩnh. ?></button>
	<?php
endif;
