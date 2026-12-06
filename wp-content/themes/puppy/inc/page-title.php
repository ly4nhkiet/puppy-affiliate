<?php
/**
 * Tiêu đề mặc định (H1) của page.
 *
 * Tiêu đề bị ẩn khi:
 * - Trang có block Puppy Hero Banner (hero đã có tiêu đề riêng), hoặc
 * - Bật "Ẩn tiêu đề trang" trong sidebar editor (Page → Hiển thị tiêu đề).
 *
 * @package puppy
 */

/**
 * Meta lưu lựa chọn ẩn tiêu đề.
 */
function puppy_register_page_title_meta() {
	register_post_meta(
		'page',
		'puppy_hide_title',
		array(
			'type'          => 'boolean',
			'single'        => true,
			'default'       => false,
			'show_in_rest'  => true,
			'auth_callback' => static function ( $allowed, $meta_key, $post_id ) {
				return current_user_can( 'edit_post', $post_id );
			},
		)
	);
}
add_action( 'init', 'puppy_register_page_title_meta' );

/**
 * Có hiển thị tiêu đề mặc định của page không.
 *
 * @param int|WP_Post|null $post Page, mặc định page hiện tại.
 * @return bool
 */
function puppy_show_page_title( $post = null ) {
	$post = get_post( $post );

	if ( ! $post ) {
		return true;
	}

	$show = ! get_post_meta( $post->ID, 'puppy_hide_title', true ) && ! has_block( 'puppy/hero-banner', $post );

	/**
	 * Lọc việc hiển thị tiêu đề page.
	 *
	 * @param bool    $show Hiển thị hay không.
	 * @param WP_Post $post Page.
	 */
	return (bool) apply_filters( 'puppy_show_page_title', $show, $post );
}

/**
 * Panel "Tiêu đề trang" trong sidebar của editor (chỉ cho page).
 */
function puppy_enqueue_page_title_panel() {
	$path = get_template_directory() . '/js/editor/page-title.js';

	wp_enqueue_script(
		'puppy-page-title-panel',
		get_template_directory_uri() . '/js/editor/page-title.js',
		array( 'wp-plugins', 'wp-editor', 'wp-components', 'wp-data', 'wp-core-data', 'wp-element', 'wp-i18n' ),
		file_exists( $path ) ? (string) filemtime( $path ) : _S_VERSION,
		true
	);
}
add_action( 'enqueue_block_editor_assets', 'puppy_enqueue_page_title_panel' );
