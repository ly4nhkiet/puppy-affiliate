<?php
/**
 * Block Columns (core/columns): chỉnh khoảng cách giữa các cột.
 *
 * Theme không bật `settings.spacing.blockGap` (bật sẽ đổi margin / gap mặc định của mọi Group, Row,
 * Stack trên toàn site) nên ô "Block spacing" của WordPress không hiện — và WordPress chỉ render gap
 * theo block khi blockGap bật ở cấp toàn cục. Thay vào đó core/columns có 2 attribute riêng
 * (cùng cách với Grid — inc/group-grid-gap.php):
 * - puppyColumnGap: khoảng cách ngang giữa các cột (px), rỗng = mặc định 2em của WordPress,
 * - puppyRowGap:    khoảng cách dọc khi cột xếp chồng trên mobile (< 782px) (px), rỗng = mặc định.
 * Frontend: thêm `column-gap` / `row-gap` inline vào thẻ .wp-block-columns.
 * Editor: js/editor/columns-gap.js (tab Styles → panel "Khoảng cách cột" + preview).
 *
 * @package puppy
 */

/**
 * Khai báo attribute cho core/columns phía server.
 *
 * @param array  $args       Tham số đăng ký block.
 * @param string $block_type Tên block.
 * @return array
 */
function puppy_columns_gap_attributes( $args, $block_type ) {
	if ( 'core/columns' !== $block_type ) {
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
add_filter( 'register_block_type_args', 'puppy_columns_gap_attributes', 10, 2 );

/**
 * Frontend: gắn gap inline vào thẻ ngoài của Columns.
 *
 * @param string $block_content HTML của block.
 * @param array  $block         Block đã parse.
 * @return string
 */
function puppy_render_columns_gap( $block_content, $block ) {
	$style = '';

	foreach ( array(
		'puppyColumnGap' => 'column-gap',
		'puppyRowGap'    => 'row-gap',
	) as $key => $property ) {
		if ( isset( $block['attrs'][ $key ] ) && is_numeric( $block['attrs'][ $key ] ) ) {
			$style .= sprintf( '%s:%dpx;', $property, max( 0, min( 200, (int) $block['attrs'][ $key ] ) ) );
		}
	}

	if ( '' === $style ) {
		return $block_content;
	}

	$processor = new WP_HTML_Tag_Processor( $block_content );

	if ( ! $processor->next_tag( array( 'class_name' => 'wp-block-columns' ) ) ) {
		return $block_content;
	}

	$current = trim( (string) $processor->get_attribute( 'style' ) );
	if ( '' !== $current && ! str_ends_with( $current, ';' ) ) {
		$current .= ';';
	}
	$processor->set_attribute( 'style', $current . $style );

	return $processor->get_updated_html();
}
add_filter( 'render_block_core/columns', 'puppy_render_columns_gap', 10, 2 );

/**
 * Editor script.
 */
function puppy_enqueue_columns_gap_editor() {
	$path = get_template_directory() . '/js/editor/columns-gap.js';

	wp_enqueue_script(
		'puppy-columns-gap',
		get_template_directory_uri() . '/js/editor/columns-gap.js',
		array( 'wp-hooks', 'wp-compose', 'wp-element', 'wp-i18n', 'wp-block-editor', 'wp-components' ),
		file_exists( $path ) ? (string) filemtime( $path ) : _S_VERSION,
		true
	);
}
add_action( 'enqueue_block_editor_assets', 'puppy_enqueue_columns_gap_editor' );
