<?php
/**
 * Block Group (core/group) với HTML element = <section>.
 *
 * Khi chọn Group → Advanced → HTML element = "section":
 * - Thẻ ngoài nhận class `block-section` (nền tràn màn hình, padding mặc định 68px — section.css).
 *   Padding / màu nền chọn trong Group vẫn được ưu tiên (inline style, class has-*-background-color).
 * - Layout của Group (Flow, Constrained, Stack, Row, Grid) bị gỡ khỏi thẻ ngoài và chuyển vào
 *   một wrapper `<div class="site-container …">` bọc nội dung bên trong → nội dung canh giữa
 *   theo container 1156px của site, layout Group áp dụng bên trong container.
 * Editor: js/editor/group-section.js thêm class `block-section` và giả lập container (editor.css).
 *
 * @package puppy
 */

/**
 * Class layout của Group cần chuyển vào wrapper bên trong.
 *
 * @param string $class_name Tên class.
 * @return bool
 */
function puppy_is_group_layout_class( $class_name ) {
	return (bool) preg_match(
		'/^(is-layout-|wp-block-group-is-layout-|wp-container-core-group-is-layout-|is-content-justification-)|^(has-global-padding|is-vertical|is-horizontal|is-nowrap)$/',
		$class_name
	);
}

/**
 * Render Group dạng <section>: thêm `block-section`, bọc nội dung trong `site-container`.
 *
 * @param string $block_content HTML của block.
 * @param array  $block         Block đã parse.
 * @return string
 */
function puppy_render_group_section( $block_content, $block ) {
	if ( 'section' !== ( $block['attrs']['tagName'] ?? 'div' ) || '' === trim( $block_content ) ) {
		return $block_content;
	}

	$processor = new WP_HTML_Tag_Processor( $block_content );

	if ( ! $processor->next_tag( 'section' ) ) {
		return $block_content;
	}

	$layout_classes = array();
	foreach ( $processor->class_list() as $class_name ) {
		if ( puppy_is_group_layout_class( $class_name ) ) {
			$layout_classes[] = $class_name;
		}
	}

	foreach ( $layout_classes as $class_name ) {
		$processor->remove_class( $class_name );
	}
	$processor->add_class( 'block-section' );

	$html = $processor->get_updated_html();

	// Tách thẻ mở <section …>, nội dung, thẻ đóng </section> cuối cùng.
	$open_end  = strpos( $html, '>' );
	$close_pos = strripos( $html, '</section>' );

	if ( false === $open_end || false === $close_pos || $close_pos < $open_end ) {
		return $html;
	}

	$inner_classes = array_merge( array( 'site-container' ), $layout_classes );

	return substr( $html, 0, $open_end + 1 )
		. '<div class="' . esc_attr( implode( ' ', $inner_classes ) ) . '">'
		. substr( $html, $open_end + 1, $close_pos - $open_end - 1 )
		. '</div>'
		. substr( $html, $close_pos );
}
add_filter( 'render_block_core/group', 'puppy_render_group_section', 10, 2 );

/**
 * Editor: thêm class `block-section` cho Group dạng section.
 */
function puppy_enqueue_group_section_editor() {
	$path = get_template_directory() . '/js/editor/group-section.js';

	wp_enqueue_script(
		'puppy-group-section',
		get_template_directory_uri() . '/js/editor/group-section.js',
		array( 'wp-hooks', 'wp-compose', 'wp-element' ),
		file_exists( $path ) ? (string) filemtime( $path ) : _S_VERSION,
		true
	);
}
add_action( 'enqueue_block_editor_assets', 'puppy_enqueue_group_section_editor' );
