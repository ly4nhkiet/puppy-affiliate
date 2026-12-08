<?php
/**
 * Block style "Nội dung bài viết" (`is-style-prose`) cho core/group và core/column.
 *
 * Áp dụng style nội dung bài viết (.prose — src/css/typography.css + src/css/content.css: cỡ chữ,
 * H2 / H3 trong bài, khoảng cách 22px giữa các khối, danh sách, link, caption…) cho một vùng bất kỳ
 * trên Page / bài viết: chọn Group hoặc Column → tab Styles → "Nội dung bài viết".
 *
 * Frontend: thêm class `prose` vào thẻ ngoài của block; Group dạng <section> (inc/group-section.php)
 * thì thêm vào div.site-container bên trong (nơi chứa trực tiếp các khối con).
 * Editor: js/editor/prose-style.js thêm class `prose` để preview giống frontend.
 * Không viết lại CSS: dùng chung class `.prose` của bài viết.
 *
 * @package puppy
 */

/**
 * Block hỗ trợ style "Nội dung bài viết".
 *
 * @return string[]
 */
function puppy_prose_style_blocks() {
	return array( 'core/group', 'core/column' );
}

/**
 * Đăng ký block style.
 */
function puppy_register_prose_style() {
	foreach ( puppy_prose_style_blocks() as $puppy_block ) {
		register_block_style(
			$puppy_block,
			array(
				'name'  => 'prose',
				'label' => __( 'Nội dung bài viết', 'puppy' ),
			)
		);
	}
}
add_action( 'init', 'puppy_register_prose_style' );

/**
 * Frontend: block có class is-style-prose nhận thêm class `prose`.
 *
 * Chạy sau puppy_render_group_section() (priority 10) để Group <section> đã được bọc site-container.
 *
 * @param string $html  HTML của block.
 * @param array  $block Block đã parse.
 * @return string
 */
function puppy_render_prose_style( $html, $block ) {
	$class_name = isset( $block['attrs']['className'] ) ? (string) $block['attrs']['className'] : '';

	if ( '' === $html || ! preg_match( '/(^|\s)is-style-prose(\s|$)/', $class_name ) ) {
		return $html;
	}

	$tags = new WP_HTML_Tag_Processor( $html );

	if ( ! $tags->next_tag() ) {
		return $html;
	}

	// Group dạng section: nội dung nằm trong <div class="site-container"> ngay bên trong.
	if ( $tags->has_class( 'block-section' ) && $tags->next_tag() && $tags->has_class( 'site-container' ) ) {
		$tags->add_class( 'prose' );
		return $tags->get_updated_html();
	}

	$tags = new WP_HTML_Tag_Processor( $html );
	$tags->next_tag();
	$tags->add_class( 'prose' );

	return $tags->get_updated_html();
}
add_filter( 'render_block_core/group', 'puppy_render_prose_style', 20, 2 );
add_filter( 'render_block_core/column', 'puppy_render_prose_style', 20, 2 );

/**
 * Editor: thêm class `prose` cho block đang chọn style "Nội dung bài viết".
 */
function puppy_enqueue_prose_style_editor() {
	$path = get_template_directory() . '/js/editor/prose-style.js';

	wp_enqueue_script(
		'puppy-prose-style',
		get_template_directory_uri() . '/js/editor/prose-style.js',
		array( 'wp-hooks', 'wp-compose', 'wp-element' ),
		file_exists( $path ) ? (string) filemtime( $path ) : _S_VERSION,
		true
	);
}
add_action( 'enqueue_block_editor_assets', 'puppy_enqueue_prose_style_editor' );
