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
	if ( $puppy_grid['showDividers'] ) {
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

$puppy_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'block-section card-grid' . ( $puppy_grid['showBottomDivider'] ? ' card-grid--bottom-divider' : '' ),
		'style' => puppy_block_section_style( $puppy_grid ) . $puppy_color_vars . $puppy_row_space,
	)
);
?>
<section <?php echo $puppy_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() đã escape. ?>>
	<div class="site-container">
		<div class="card-grid__inner">
			<ol class="<?php echo esc_attr( implode( ' ', $puppy_list_classes ) ); ?>">
				<?php foreach ( $puppy_items as $puppy_index => $puppy_item ) : ?>
					<li class="card-grid__item">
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
