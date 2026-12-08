<?php
/**
 * Render block puppy/card-grid (frontend).
 *
 * Markup phải khớp với phần preview trong index.js.
 *
 * @package puppy
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (không dùng).
 * @var WP_Block $block      Block instance.
 */

$puppy_grid = wp_parse_args(
	$attributes,
	array(
		'layout'            => 'columns',
		'rowStyle'          => 'default',
		'columns'           => 3,
		'cardStyle'         => 'plain',
		'cardSize'          => 'default',
		'showImage'         => false,
		'showIcon'          => false,
		'showNumber'        => true,
		'showDividers'      => true,
		'showBottomDivider' => true,
		'rowSpacing'        => 24,
		'titleLevel'        => 3,
		'items'             => array(),
	)
);

// Bỏ thẻ không có cả tiêu đề lẫn nội dung.
$puppy_items = array_values(
	array_filter(
		(array) $puppy_grid['items'],
		static function ( $item ) {
			return is_array( $item )
				&& ( '' !== trim( wp_strip_all_tags( $item['title'] ?? '' ) ) || '' !== trim( wp_strip_all_tags( $item['text'] ?? '' ) ) );
		}
	)
);

if ( ! $puppy_items ) {
	return;
}

$puppy_columns   = in_array( (int) $puppy_grid['columns'], array( 2, 3, 4 ), true ) ? (int) $puppy_grid['columns'] : 3;
$puppy_title_tag = 4 === (int) $puppy_grid['titleLevel'] ? 'h4' : 'h3';

$puppy_rows = 'rows' === $puppy_grid['layout'];

// Kiểu thẻ (chỉ chế độ cột): plain = đường chia dọc (mặc định) | boxed = hộp riêng | bordered = lưới kẻ ô | facts = bảng thông số.
$puppy_style = $puppy_rows || ! in_array( $puppy_grid['cardStyle'], array( 'boxed', 'bordered', 'facts' ), true ) ? 'plain' : $puppy_grid['cardStyle'];
$puppy_plain = 'plain' === $puppy_style;

// Chế độ cột: lưới 2/3/4 cột, đường chia dọc. Chế độ hàng: mỗi thẻ một hàng, đường kẻ ngang.
if ( $puppy_rows ) {
	$puppy_list_classes = array( 'card-grid__list', 'card-grid__list--rows' );
	// Kiểu "bước": số thứ tự bên trái, tiêu đề nhỏ (text-h4) + mô tả bên phải.
	if ( 'steps' === $puppy_grid['rowStyle'] ) {
		$puppy_list_classes[] = 'card-grid__list--steps';
	}
	if ( $puppy_grid['showDividers'] ) {
		$puppy_list_classes[] = 'card-grid__list--row-dividers';
	}
} else {
	$puppy_list_classes = array( 'card-grid__list', 'card-grid__list--cols-' . $puppy_columns );
	if ( $puppy_plain && $puppy_grid['showDividers'] ) {
		$puppy_list_classes[] = 'card-grid__list--dividers';
	}
}

// Chế độ hàng: khoảng cách trên / dưới mỗi hàng (px), áp dụng cho mọi thẻ.
$puppy_row_space = $puppy_rows ? sprintf( '--card-row-space:%dpx;', max( 0, min( 120, (int) $puppy_grid['rowSpacing'] ) ) ) : '';

// Màu chữ tùy chỉnh (slug palette, rỗng = mặc định).
$puppy_color_vars = puppy_block_color_vars(
	$puppy_grid,
	array(
		'numberColor' => '--card-num-color',
		'titleColor'  => '--card-title-color',
		'textColor'   => '--card-text-color',
	)
);

$puppy_wrapper_classes = array_filter(
	array(
		'block-section',
		'card-grid',
		$puppy_plain && $puppy_grid['showBottomDivider'] ? 'card-grid--bottom-divider' : '',
		$puppy_plain ? '' : 'card-grid--style-' . $puppy_style,
		'compact' === $puppy_grid['cardSize'] ? 'card-grid--compact' : '',
	)
);

$puppy_wrapper = get_block_wrapper_attributes(
	array(
		'class' => implode( ' ', $puppy_wrapper_classes ),
		'style' => puppy_block_section_style( $puppy_grid ) . $puppy_color_vars . $puppy_row_space,
	)
);
?>
<section <?php echo $puppy_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() đã escape. ?>>
	<div class="site-container">
		<div class="card-grid__inner">
			<ol class="<?php echo esc_attr( implode( ' ', $puppy_list_classes ) ); ?>">
				<?php foreach ( $puppy_items as $puppy_index => $puppy_item ) : ?>
					<?php
					$puppy_image = $puppy_grid['showImage'] && ! $puppy_rows ? puppy_block_item_image( $puppy_item, 'card-grid__image', '(min-width: 1024px) 22rem, (min-width: 768px) 50vw, 100vw' ) : '';
					$puppy_icon  = $puppy_grid['showIcon'] ? puppy_block_icon_svg( (string) ( $puppy_item['icon'] ?? '' ) ) : '';
					?>
					<li class="card-grid__item<?php echo $puppy_icon ? ' card-grid__item--has-icon' : ''; ?>">
						<?php if ( $puppy_image ) : ?>
							<div class="card-grid__media"><?php echo $puppy_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- puppy_block_item_image() đã escape. ?></div>
						<?php endif; ?>

						<?php if ( $puppy_icon ) : ?>
							<span class="card-grid__icon"><?php echo $puppy_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG tĩnh từ puppy_block_icons(). ?></span>
						<?php endif; ?>

						<?php if ( $puppy_grid['showNumber'] ) : ?>
							<span class="card-grid__num" aria-hidden="true"><?php echo esc_html( str_pad( (string) ( $puppy_index + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
						<?php endif; ?>

						<?php if ( ! empty( $puppy_item['title'] ) ) : ?>
							<<?php echo esc_html( $puppy_title_tag ); ?> class="card-grid__title"><?php echo wp_kses_post( $puppy_item['title'] ); ?></<?php echo esc_html( $puppy_title_tag ); ?>>
						<?php endif; ?>

						<?php if ( ! empty( $puppy_item['text'] ) ) : ?>
							<p class="card-grid__text"><?php echo wp_kses_post( $puppy_item['text'] ); ?></p>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
	</div>
</section>
