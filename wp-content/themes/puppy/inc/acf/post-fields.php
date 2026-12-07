<?php
/**
 * ACF field đăng ký trong code.
 *
 * - Group "Header bài viết": `breadcrumb_title` (tiêu đề ngắn cuối breadcrumb) — dùng ở
 *   inc/post-header.php. Nhãn xanh trên tiêu đề lấy từ chuyên mục, không phải field.
 * - Group "Tùy chọn bài viết" (sidebar): `hide_disclosure` — ẩn ghi chú affiliate (inc/post-disclosure.php),
 *   `hide_toc` — ẩn mục lục (inc/post-toc.php) cho riêng một bài.
 * Hiện trên mọi post type public (trừ attachment).
 *
 * Các field nhập nội dung khác (`min_read`, `review_badge`, `author_credential`) tạo trong
 * ACF → Field Groups (lưu database), đọc bằng helper trong inc/post-meta.php.
 *
 * @package puppy
 */

/**
 * Đăng ký field group "Ghi chú affiliate".
 */
function puppy_register_acf_post_fields() {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}

	$location = array();
	foreach ( array_keys( puppy_disclosure_available_post_types() ) as $post_type ) {
		$location[] = array(
			array(
				'param'    => 'post_type',
				'operator' => '==',
				'value'    => $post_type,
			),
		);
	}

	acf_add_local_field_group(
		array(
			'key'        => 'group_puppy_post_header',
			'title'      => __( 'Header bài viết', 'puppy' ),
			'fields'     => array(
				array(
					'key'          => 'field_puppy_breadcrumb_title',
					'label'        => __( 'Tiêu đề ngắn (breadcrumb)', 'puppy' ),
					'name'         => 'breadcrumb_title',
					'type'         => 'text',
					'instructions' => __( 'Hiện ở cuối breadcrumb. Để trống = tiêu đề bài.', 'puppy' ),
				),
			),
			'location'   => $location,
			'menu_order' => 5,
			'position'   => 'normal',
			'style'      => 'default',
		)
	);

	acf_add_local_field_group(
		array(
			'key'      => 'group_puppy_disclosure',
			'title'    => __( 'Tùy chọn bài viết', 'puppy' ),
			'fields'   => array(
				array(
					'key'           => 'field_puppy_hide_disclosure',
					'label'         => __( 'Ẩn ghi chú affiliate', 'puppy' ),
					'name'          => 'hide_disclosure',
					'type'          => 'true_false',
					'instructions'  => __( 'Nội dung ghi chú sửa chung ở Appearance → Customize → Bài viết.', 'puppy' ),
					'ui'            => 1,
					'default_value' => 0,
				),
				array(
					'key'           => 'field_puppy_hide_toc',
					'label'         => __( 'Ẩn mục lục', 'puppy' ),
					'name'          => 'hide_toc',
					'type'          => 'true_false',
					'instructions'  => __( 'Ẩn “On This Page” ở cột phải. Cấp heading làm mục lục chỉnh ở Appearance → Customize → Bài viết.', 'puppy' ),
					'ui'            => 1,
					'default_value' => 0,
				),
			),
			'location' => $location,
			'position' => 'side',
			'style'    => 'default',
		)
	);
}
add_action( 'init', 'puppy_register_acf_post_fields', 20 );
