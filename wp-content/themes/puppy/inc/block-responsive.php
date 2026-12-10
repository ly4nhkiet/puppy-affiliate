<?php
/**
 * Panel "Hiển thị theo thiết bị" (tab Styles của block).
 *
 * 1. Mọi block: ẩn trên Mobile (< 768px) / Tablet (768–1023px) / Desktop (≥ 1024px)
 *    — attribute puppyHideMobile / puppyHideTablet / puppyHideDesktop → class
 *    `puppy-hide-mobile|tablet|desktop` trên thẻ ngoài của block.
 * 2. Row (core/group, layout flex ngang), chỉ áp dụng trên mobile (< 768px):
 *    - puppyMobileStack:   xếp dọc như Stack (class `puppy-m-stack`),
 *    - puppyMobileReverse: đảo thứ tự (`puppy-m-reverse`),
 *    - puppyMobileJustify: căn left | center | right | between (`puppy-m-justify-*`;
 *      khi xếp dọc "between" = các mục full width),
 *    - puppyMobileGap:     khoảng cách (px) → biến `--puppy-m-gap` + class `puppy-m-gap`.
 *    Gắn vào phần tử `is-layout-flex` (thẻ Group, hoặc wrapper `site-container` khi Group là
 *    <section> — inc/group-section.php).
 *
 * CSS: src/css/responsive.css (main + editor). Editor: js/editor/block-responsive.js
 * (trong editor block bị ẩn chỉ mờ đi để vẫn sửa được).
 *
 * @package puppy
 */

/**
 * Attribute ẩn theo thiết bị (mọi block).
 *
 * @return array<string, string> attribute => class.
 */
function puppy_block_hide_attributes() {
	return array(
		'puppyHideMobile'  => 'puppy-hide-mobile',
		'puppyHideTablet'  => 'puppy-hide-tablet',
		'puppyHideDesktop' => 'puppy-hide-desktop',
	);
}

/**
 * Khai báo attribute phía server (cần cho block dynamic / ServerSideRender).
 *
 * @param array  $args       Tham số đăng ký block.
 * @param string $block_type Tên block.
 * @return array
 */
function puppy_block_responsive_attributes( $args, $block_type ) {
	$extra = array();

	foreach ( array_keys( puppy_block_hide_attributes() ) as $key ) {
		$extra[ $key ] = array( 'type' => 'boolean' );
	}

	if ( 'core/group' === $block_type ) {
		$extra['puppyMobileStack']   = array( 'type' => 'boolean' );
		$extra['puppyMobileReverse'] = array( 'type' => 'boolean' );
		$extra['puppyMobileJustify'] = array( 'type' => 'string' );
		$extra['puppyMobileGap']     = array( 'type' => 'number' );
	}

	$args['attributes'] = array_merge( $args['attributes'] ?? array(), $extra );

	return $args;
}
add_filter( 'register_block_type_args', 'puppy_block_responsive_attributes', 10, 2 );

/**
 * Thêm class vào thẻ đầu tiên (hoặc thẻ đầu có class cho trước) của HTML.
 *
 * @param string      $html       HTML.
 * @param string[]    $classes    Class cần thêm.
 * @param string      $style      Inline style cần nối thêm.
 * @param string|null $class_name Chỉ áp vào thẻ đầu tiên có class này.
 * @return string
 */
function puppy_block_responsive_add_classes( $html, $classes, $style = '', $class_name = null ) {
	$processor = new WP_HTML_Tag_Processor( $html );
	$query     = $class_name ? array( 'class_name' => $class_name ) : null;

	if ( ! $processor->next_tag( $query ) ) {
		return $html;
	}

	foreach ( $classes as $class ) {
		$processor->add_class( $class );
	}

	if ( '' !== $style ) {
		$current = trim( (string) $processor->get_attribute( 'style' ) );
		if ( '' !== $current && ! str_ends_with( $current, ';' ) ) {
			$current .= ';';
		}
		$processor->set_attribute( 'style', $current . $style );
	}

	return $processor->get_updated_html();
}

/**
 * Class mobile của Row.
 *
 * @param array $attrs Attributes của block.
 * @return array{classes: string[], style: string}
 */
function puppy_block_row_mobile( $attrs ) {
	$classes = array();
	$style   = '';

	if ( ! empty( $attrs['puppyMobileStack'] ) ) {
		$classes[] = 'puppy-m-stack';
	}
	if ( ! empty( $attrs['puppyMobileReverse'] ) ) {
		$classes[] = 'puppy-m-reverse';
	}

	$justify = (string) ( $attrs['puppyMobileJustify'] ?? '' );
	if ( in_array( $justify, array( 'left', 'center', 'right', 'between' ), true ) ) {
		$classes[] = 'puppy-m-justify-' . $justify;
	}

	if ( isset( $attrs['puppyMobileGap'] ) && is_numeric( $attrs['puppyMobileGap'] ) ) {
		$classes[] = 'puppy-m-gap';
		$style     = sprintf( '--puppy-m-gap:%dpx;', max( 0, min( 200, (int) $attrs['puppyMobileGap'] ) ) );
	}

	return array(
		'classes' => $classes,
		'style'   => $style,
	);
}

/**
 * Frontend: gắn class Row mobile vào phần tử `is-layout-flex`.
 *
 * Priority 11: sau puppy_render_group_section (10) để Row dạng <section> áp vào wrapper.
 *
 * @param string $block_content HTML của block.
 * @param array  $block         Block đã parse.
 * @return string
 */
function puppy_render_group_row_mobile( $block_content, $block ) {
	$attrs  = $block['attrs'] ?? array();
	$layout = $attrs['layout'] ?? array();

	if ( 'flex' !== ( $layout['type'] ?? '' ) || 'vertical' === ( $layout['orientation'] ?? '' ) ) {
		return $block_content;
	}

	$row = puppy_block_row_mobile( $attrs );

	if ( ! $row['classes'] ) {
		return $block_content;
	}

	return puppy_block_responsive_add_classes( $block_content, $row['classes'], $row['style'], 'is-layout-flex' );
}
add_filter( 'render_block_core/group', 'puppy_render_group_row_mobile', 11, 2 );

/**
 * Frontend: gắn class ẩn theo thiết bị vào thẻ ngoài của block.
 *
 * @param string $block_content HTML của block.
 * @param array  $block         Block đã parse.
 * @return string
 */
function puppy_render_block_responsive( $block_content, $block ) {
	if ( '' === trim( (string) $block_content ) || empty( $block['attrs'] ) ) {
		return $block_content;
	}

	$attrs = $block['attrs'];
	$hide  = array();
	foreach ( puppy_block_hide_attributes() as $key => $class ) {
		if ( ! empty( $attrs[ $key ] ) ) {
			$hide[] = $class;
		}
	}

	if ( $hide ) {
		$block_content = puppy_block_responsive_add_classes( $block_content, $hide );
	}

	return $block_content;
}
add_filter( 'render_block', 'puppy_render_block_responsive', 11, 2 );

/**
 * Editor script.
 */
function puppy_enqueue_block_responsive_editor() {
	$path = get_template_directory() . '/js/editor/block-responsive.js';

	wp_enqueue_script(
		'puppy-block-responsive',
		get_template_directory_uri() . '/js/editor/block-responsive.js',
		array( 'wp-hooks', 'wp-compose', 'wp-element', 'wp-i18n', 'wp-block-editor', 'wp-components' ),
		file_exists( $path ) ? (string) filemtime( $path ) : _S_VERSION,
		true
	);
}
add_action( 'enqueue_block_editor_assets', 'puppy_enqueue_block_responsive_editor' );
