<?php
/**
 * Render block puppy/do-dont (frontend).
 *
 * <div class="do-dont">
 *   <div class="do-dont__col do-dont__col--do"><p class="do-dont__title">…</p><ul class="do-dont__list"><li>…</li></ul></div>
 *   <div class="do-dont__col do-dont__col--dont">…</div>
 * </div>
 * Icon trước tiêu đề / mục là CSS trang trí. Cột tắt hoặc rỗng không render.
 * Markup phải khớp phần preview trong index.js. Style: src/css/blocks/do-dont.css.
 *
 * @package puppy
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (không dùng).
 * @var WP_Block $block      Block instance.
 */

$puppy_dd = wp_parse_args(
	$attributes,
	array(
		'variant'   => 'default',
		'titleTag'  => 'p',
		'showDo'    => true,
		'doTitle'   => '',
		'doItems'   => array(),
		'showDont'  => true,
		'dontTitle' => '',
		'dontItems' => array(),
	)
);

$puppy_tag = in_array( $puppy_dd['titleTag'], array( 'h2', 'h3', 'h4', 'p' ), true ) ? $puppy_dd['titleTag'] : 'p';

$puppy_cols = array();
foreach ( array( 'do', 'dont' ) as $puppy_key ) {
	if ( ! $puppy_dd[ 'show' . ucfirst( $puppy_key ) ] ) {
		continue;
	}

	$puppy_items = array_values(
		array_filter(
			array_map( 'strval', (array) $puppy_dd[ $puppy_key . 'Items' ] ),
			static function ( $item ) {
				return '' !== trim( wp_strip_all_tags( $item ) );
			}
		)
	);
	$puppy_title = (string) $puppy_dd[ $puppy_key . 'Title' ];

	if ( $puppy_items || '' !== trim( wp_strip_all_tags( $puppy_title ) ) ) {
		$puppy_cols[ $puppy_key ] = array(
			'title' => $puppy_title,
			'items' => $puppy_items,
		);
	}
}

if ( ! $puppy_cols ) {
	return;
}

$puppy_variant = in_array( $puppy_dd['variant'], array( 'proscons', 'fit' ), true ) ? $puppy_dd['variant'] : '';

$puppy_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'do-dont' . ( $puppy_variant ? ' do-dont--' . $puppy_variant : '' ) . ( 1 === count( $puppy_cols ) ? ' do-dont--single' : '' ),
	)
);
?>
<div <?php echo $puppy_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() đã escape. ?>>
	<?php foreach ( $puppy_cols as $puppy_key => $puppy_col ) : ?>
		<div class="do-dont__col do-dont__col--<?php echo esc_attr( $puppy_key ); ?>">
			<?php if ( '' !== trim( wp_strip_all_tags( $puppy_col['title'] ) ) ) : ?>
				<<?php echo esc_attr( $puppy_tag ); ?> class="do-dont__title"><?php echo wp_kses_post( $puppy_col['title'] ); ?></<?php echo esc_attr( $puppy_tag ); ?>>
			<?php endif; ?>
			<?php if ( $puppy_col['items'] ) : ?>
				<ul class="do-dont__list">
					<?php foreach ( $puppy_col['items'] as $puppy_item ) : ?>
						<li class="do-dont__item"><?php echo wp_kses_post( $puppy_item ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>
</div>
