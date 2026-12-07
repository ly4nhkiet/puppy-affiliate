<?php
/**
 * Post meta dùng trong theme.
 *
 * `min_read` — thời gian đọc (phút) của bài viết, nhập bằng ACF field có field name `min_read`
 * (ACF lưu vào post meta cùng tên). Đăng ký meta ở đây để REST API trả về giá trị, giúp
 * editor preview của block puppy/post-list hiển thị đúng. Frontend đọc bằng puppy_get_min_read().
 *
 * @package puppy
 */

/**
 * Đăng ký meta `min_read` cho post (hiện trong REST).
 */
function puppy_register_post_meta() {
	register_post_meta(
		'post',
		'min_read',
		array(
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'sanitize_text_field',
			'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) {
				return current_user_can( 'edit_post', $post_id );
			},
		)
	);
}
add_action( 'init', 'puppy_register_post_meta' );

/**
 * Nhãn thời gian đọc của bài viết, ví dụ "6 min read". Rỗng nếu chưa nhập.
 *
 * Giá trị là số → "<số> min read"; giá trị chữ (ví dụ "10–12 min") → in nguyên.
 *
 * @param int|WP_Post $post Bài viết.
 * @return string
 */
function puppy_get_min_read( $post ) {
	$post = get_post( $post );

	if ( ! $post ) {
		return '';
	}

	$value = function_exists( 'get_field' ) ? get_field( 'min_read', $post->ID ) : get_post_meta( $post->ID, 'min_read', true );
	$value = trim( wp_strip_all_tags( (string) $value ) );

	if ( '' === $value ) {
		return '';
	}

	if ( is_numeric( $value ) ) {
		/* translators: %s: số phút đọc. */
		return sprintf( __( '%s min read', 'puppy' ), $value + 0 );
	}

	return $value;
}

/**
 * Đọc một ACF text field của bài (fallback post meta khi chưa có ACF), đã bỏ thẻ HTML.
 *
 * @param string      $name Field name.
 * @param int|WP_Post $post Bài viết.
 * @return string
 */
function puppy_get_post_text_field( $name, $post ) {
	$post = get_post( $post );

	if ( ! $post ) {
		return '';
	}

	$value = function_exists( 'get_field' ) ? get_field( $name, $post->ID ) : get_post_meta( $post->ID, $name, true );

	return trim( wp_strip_all_tags( (string) $value ) );
}

/**
 * Nhãn review của bài (ACF field `review_badge`), ví dụ "Fear-Free Standards Reviewed".
 * Dấu ✓ do template thêm, không nhập trong field. Rỗng = không hiện.
 *
 * @param int|WP_Post $post Bài viết.
 * @return string
 */
function puppy_get_review_badge( $post ) {
	return puppy_get_post_text_field( 'review_badge', $post );
}

/**
 * Chức danh tác giả (ACF field `author_credential`, field group gắn vào User Form),
 * ví dụ "Certified Dog Trainer & Puppy Specialist". Nhập một lần trong Users → Profile.
 *
 * @param int|WP_Post $post Bài viết (lấy tác giả của bài).
 * @return string
 */
function puppy_get_author_credential( $post ) {
	$post = get_post( $post );

	if ( ! $post ) {
		return '';
	}

	$value = function_exists( 'get_field' ) ? get_field( 'author_credential', 'user_' . $post->post_author ) : get_user_meta( $post->post_author, 'author_credential', true );

	return trim( wp_strip_all_tags( (string) $value ) );
}
