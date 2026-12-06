<?php
/**
 * Component: Notice (hộp ghi chú / thông báo tĩnh).
 *
 * Gọi:
 *
 * get_template_part( 'template-parts/components/notice', null, array(
 *     'label'   => 'Editorial Note:',  // HTML từ RichText, có thể rỗng
 *     'text'    => 'Program cards…',   // HTML từ RichText
 *     'variant' => 'stone',            // stone | green | amber | neutral | dark | danger
 *     'border'  => 'bar',              // bar | outline | plain
 *     'rounded' => false,
 *     'size'    => 'default',          // default (text-meta) | lg (text-body)
 *     'icon'    => false,              // icon "i" trang trí trước nội dung
 *     'class'   => '',
 * ) );
 *
 * Class CSS: src/css/notices.css. Editor tương ứng: blocks/notice-bar/index.js.
 *
 * @package puppy
 */

$puppy_args = wp_parse_args(
	$args ?? array(),
	array(
		'label'   => '',
		'text'    => '',
		'variant' => 'stone',
		'border'  => 'bar',
		'rounded' => false,
		'size'    => 'default',
		'icon'    => false,
		'class'   => '',
	)
);

$puppy_label = trim( (string) $puppy_args['label'] );
$puppy_text  = trim( (string) $puppy_args['text'] );

if ( '' === trim( wp_strip_all_tags( $puppy_label . $puppy_text ) ) ) {
	return;
}

$puppy_variant = in_array( $puppy_args['variant'], array( 'stone', 'green', 'amber', 'neutral', 'dark', 'danger' ), true ) ? $puppy_args['variant'] : 'stone';
$puppy_border  = in_array( $puppy_args['border'], array( 'bar', 'outline', 'plain' ), true ) ? $puppy_args['border'] : 'bar';

$puppy_class = implode(
	' ',
	array_filter(
		array(
			'notice',
			'notice--' . $puppy_variant,
			'notice--' . $puppy_border,
			$puppy_args['rounded'] ? 'notice--rounded' : '',
			'lg' === $puppy_args['size'] ? 'notice--lg' : '',
			$puppy_args['class'],
		)
	)
);
?>
<div class="<?php echo esc_attr( $puppy_class ); ?>" role="note">
	<?php if ( $puppy_args['icon'] ) : ?>
		<svg class="notice__icon" width="18" height="18" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true" focusable="false"><circle cx="10" cy="10" r="8"/><path d="M10 9v5M10 6.2v.1"/></svg>
	<?php endif; ?>
	<p class="notice__body">
		<?php if ( '' !== trim( wp_strip_all_tags( $puppy_label ) ) ) : ?>
			<strong class="notice__label"><?php echo wp_kses_post( $puppy_label ); ?></strong>
		<?php endif; ?>
		<?php echo wp_kses_post( $puppy_text ); ?>
	</p>
</div>
