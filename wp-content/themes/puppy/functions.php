<?php
/**
 * Puppy functions and definitions.
 *
 * Chỉ dùng để nạp các file trong inc/. Không viết logic trực tiếp ở đây.
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package puppy
 */

if ( ! defined( '_S_VERSION' ) ) {
	// Replace the version number of the theme on each release.
	define( '_S_VERSION', '1.0.0' );
}

/**
 * Composer autoload (thư viện PHP của theme, ví dụ svg-sanitize).
 */
if ( file_exists( get_template_directory() . '/vendor/autoload.php' ) ) {
	require get_template_directory() . '/vendor/autoload.php';
}

/**
 * Theme setup: theme supports, menus, content width, sidebars.
 */
require get_template_directory() . '/inc/setup.php';

/**
 * Vite helpers: dev server detection, manifest, asset URLs.
 */
require get_template_directory() . '/inc/vite.php';

/**
 * Enqueue scripts and styles.
 */
require get_template_directory() . '/inc/enqueue.php';

/**
 * Header: nút CTA chỉnh trong Customizer.
 */
require get_template_directory() . '/inc/header-cta.php';
require get_template_directory() . '/inc/header-nav.php';
require get_template_directory() . '/inc/footer.php';

/**
 * Gutenberg blocks của theme (blocks/*).
 */
require get_template_directory() . '/inc/post-meta.php';
require get_template_directory() . '/inc/post-disclosure.php';
require get_template_directory() . '/inc/post-header.php';
require get_template_directory() . '/inc/post-toc.php';
require get_template_directory() . '/inc/post-author-box.php';
require get_template_directory() . '/inc/post-related.php';
require get_template_directory() . '/inc/archive-hub.php';
require get_template_directory() . '/inc/author.php';
require get_template_directory() . '/inc/breadcrumb.php';
require get_template_directory() . '/inc/page-menu.php';
require get_template_directory() . '/inc/acf/post-fields.php';
require get_template_directory() . '/inc/acf/term-fields.php';
require get_template_directory() . '/inc/block-helpers.php';
require get_template_directory() . '/inc/blocks.php';
require get_template_directory() . '/inc/group-section.php';
require get_template_directory() . '/inc/group-grid-gap.php';
require get_template_directory() . '/inc/columns-gap.php';
require get_template_directory() . '/inc/block-responsive.php';
require get_template_directory() . '/inc/prose-style.php';
require get_template_directory() . '/inc/block-styles.php';

/**
 * Form builder: Forms (admin) + shortcode [puppy_form id="…"] + xử lý gửi / entries.
 */
require get_template_directory() . '/inc/forms/forms.php';
require get_template_directory() . '/inc/forms/submit.php';
require get_template_directory() . '/inc/forms/shortcode.php';
if ( is_admin() ) {
	require get_template_directory() . '/inc/forms/admin.php';
}

/**
 * Ẩn / hiện tiêu đề mặc định của page.
 */
require get_template_directory() . '/inc/page-title.php';

/**
 * Cho phép upload SVG (đã sanitize) trong Media Library.
 */
require get_template_directory() . '/inc/svg-upload.php';

/**
 * Implement the Custom Header feature.
 */
require get_template_directory() . '/inc/custom-header.php';

/**
 * Custom template tags for this theme.
 */
require get_template_directory() . '/inc/template-tags.php';

/**
 * Functions which enhance the theme by hooking into WordPress.
 */
require get_template_directory() . '/inc/template-functions.php';

/**
 * Customizer additions.
 */
require get_template_directory() . '/inc/customizer.php';

/**
 * Load Jetpack compatibility file.
 */
if ( defined( 'JETPACK__VERSION' ) ) {
	require get_template_directory() . '/inc/jetpack.php';
}
