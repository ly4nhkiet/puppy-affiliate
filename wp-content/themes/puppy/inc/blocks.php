<?php
/**
 * Gutenberg blocks của theme.
 *
 * Mỗi block một thư mục trong blocks/<ten-block>/ gồm:
 * - block.json      khai báo block, attributes
 * - index.js        editor (JS thuần dùng global `wp`, không cần build)
 * - index.asset.php dependencies của index.js
 * - render.php      HTML frontend (dynamic block)
 * Style của block nằm trong src/css/blocks/<ten-block>.css (import vào main.css và editor.css).
 * Helper dùng chung: PHP inc/block-helpers.php, JS blocks/shared/editor.js, CSS src/css/blocks/section.css.
 *
 * @package puppy
 */

/**
 * Đăng ký tất cả block trong thư mục blocks/.
 */
function puppy_register_blocks() {
	// Helper editor dùng chung (window.puppyBlockEditor) — block khai báo trong index.asset.php.
	$shared = get_template_directory() . '/blocks/shared/editor.js';
	wp_register_script(
		'puppy-block-editor',
		get_template_directory_uri() . '/blocks/shared/editor.js',
		array( 'wp-element', 'wp-i18n', 'wp-block-editor', 'wp-components' ),
		file_exists( $shared ) ? (string) filemtime( $shared ) : _S_VERSION,
		true
	);

	// Bộ icon dùng chung (nguồn: puppy_block_icons()) cho puppyBlockEditor.iconSvg().
	wp_add_inline_script(
		'puppy-block-editor',
		'window.puppyBlockIcons = ' . wp_json_encode( puppy_block_icons() ) . ';',
		'before'
	);

	$block_dirs = glob( get_template_directory() . '/blocks/*', GLOB_ONLYDIR );

	foreach ( (array) $block_dirs as $block_dir ) {
		if ( file_exists( $block_dir . '/block.json' ) ) {
			register_block_type( $block_dir );
		}
	}
}
add_action( 'init', 'puppy_register_blocks' );

/**
 * Pattern category for the theme's page templates (patterns/*.php).
 */
function puppy_register_pattern_categories() {
	register_block_pattern_category(
		'puppy-pages',
		array( 'label' => __( 'Puppy – Trang mẫu', 'puppy' ) )
	);
}
add_action( 'init', 'puppy_register_pattern_categories', 9 );

/**
 * Nhóm block "Puppy" trong bảng chèn block.
 *
 * @param array $categories Danh sách nhóm block.
 * @return array
 */
function puppy_block_categories( $categories ) {
	array_unshift(
		$categories,
		array(
			'slug'  => 'puppy',
			'title' => __( 'Puppy', 'puppy' ),
			'icon'  => null,
		)
	);

	return $categories;
}
add_filter( 'block_categories_all', 'puppy_block_categories' );

/**
 * Nạp CSS của theme vào iframe editor để block preview giống frontend.
 */
function puppy_enqueue_editor_assets() {
	if ( ! is_admin() ) {
		return;
	}

	puppy_vite_enqueue_style( 'src/css/editor.css', 'puppy-editor' );
}
add_action( 'enqueue_block_assets', 'puppy_enqueue_editor_assets' );
