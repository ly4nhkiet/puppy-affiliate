<?php
/**
 * Block Grid (core/group, layout = grid): chỉnh khoảng cách giữa các cột / hàng.
 *
 * Theme không bật `settings.spacing.blockGap` trong theme.json (bật sẽ đổi margin / gap mặc định
 * của mọi Group, Row, Stack trên toàn site), nên ô "Block spacing" của WordPress không hiện.
 * Thay vào đó Group dạng Grid có 2 attribute riêng:
 * - puppyColumnGap: khoảng cách giữa các cột (px), rỗng = mặc định (0.5em của WordPress),
 * - puppyRowGap:    khoảng cách giữa các hàng (px), rỗng = mặc định.
 * Frontend: thêm `column-gap` / `row-gap` vào phần tử có class `is-layout-grid` (thẻ Group,
 * hoặc wrapper `site-container` khi Group là <section> — inc/group-section.php).
 * Editor: js/editor/group-grid-gap.js (panel "Khoảng cách lưới" + preview).
 *
 * @package puppy
 */

/**
 * Khai báo attribute cho core/group phía server.
 *
 * @param array  $args       Tham số đăng ký block.
 * @param string $block_type Tên block.
 * @return array
 */
function puppy_group_grid_gap_attributes( $args, $block_type ) {
	if ( 'core/group' !== $block_type ) {
		return $args;
	}

	$args['attributes'] = array_merge(
		$args['attributes'] ?? array(),
		array(
			'puppyColumnGap' => array( 'type' => 'number' ),
			'puppyRowGap'    => array( 'type' => 'number' ),
		)
	);

	return $args;
}
add_filter( 'register_block_type_args', 'puppy_group_grid_gap_attributes', 10, 2 );

/**
 * Inline style gap cho Group dạng Grid.
 *
 * @param array $attrs Attributes của block.
 * @return string
 */
function puppy_group_grid_gap_style( $attrs ) {
	$style = '';

	foreach ( array(
		'puppyColumnGap' => 'column-gap',
		'puppyRowGap'    => 'row-gap',
	) as $key => $property ) {
		if ( isset( $attrs[ $key ] ) && is_numeric( $attrs[ $key ] ) ) {
			$style .= sprintf( '%s:%dpx;', $property, max( 0, min( 200, (int) $attrs[ $key ] ) ) );
		}
	}

	/*
	 * Grid có cả "số cột" lẫn "độ rộng cột tối thiểu": WordPress tính grid-template-columns theo gap
	 * mặc định (24px). Gap cột khác đi thì tính lại để vẫn đủ số cột, không bị rớt xuống ít cột hơn.
	 */
	$layout    = $attrs['layout'] ?? array();
	$count     = (int) ( $layout['columnCount'] ?? 0 );
	$min_width = (string) ( $layout['minimumColumnWidth'] ?? '' );

	if ( isset( $attrs['puppyColumnGap'] ) && is_numeric( $attrs['puppyColumnGap'] ) && $count > 1 && preg_match( '/^\d+(\.\d+)?(px|rem|em|%|vw)$/', $min_width ) ) {
		$style .= sprintf(
			'grid-template-columns:repeat(auto-fill, minmax(max(min(%1$s, 100%%), (100%% - (%2$dpx * (%3$d - 1))) / %3$d), 1fr));',
			$min_width,
			max( 0, min( 200, (int) $attrs['puppyColumnGap'] ) ),
			$count
		);
	}

	return $style;
}

/**
 * Frontend: gắn gap vào phần tử layout grid của Group.
 *
 * Chạy sau puppy_render_group_section (priority 10) để áp vào wrapper `site-container` nếu có.
 *
 * @param string $block_content HTML của block.
 * @param array  $block         Block đã parse.
 * @return string
 */
function puppy_render_group_grid_gap( $block_content, $block ) {
	if ( 'grid' !== ( $block['attrs']['layout']['type'] ?? '' ) ) {
		return $block_content;
	}

	$style = puppy_group_grid_gap_style( $block['attrs'] );

	if ( '' === $style ) {
		return $block_content;
	}

	$processor = new WP_HTML_Tag_Processor( $block_content );

	if ( ! $processor->next_tag( array( 'class_name' => 'is-layout-grid' ) ) ) {
		return $block_content;
	}

	$current = trim( (string) $processor->get_attribute( 'style' ) );
	if ( '' !== $current && ! str_ends_with( $current, ';' ) ) {
		$current .= ';';
	}
	$processor->set_attribute( 'style', $current . $style );

	return $processor->get_updated_html();
}
add_filter( 'render_block_core/group', 'puppy_render_group_grid_gap', 11, 2 );

/**
 * Editor script.
 */
function puppy_enqueue_group_grid_gap_editor() {
	$path = get_template_directory() . '/js/editor/group-grid-gap.js';

	wp_enqueue_script(
		'puppy-group-grid-gap',
		get_template_directory_uri() . '/js/editor/group-grid-gap.js',
		array( 'wp-hooks', 'wp-compose', 'wp-element', 'wp-i18n', 'wp-block-editor', 'wp-components' ),
		file_exists( $path ) ? (string) filemtime( $path ) : _S_VERSION,
		true
	);
}
add_action( 'enqueue_block_editor_assets', 'puppy_enqueue_group_grid_gap_editor' );
