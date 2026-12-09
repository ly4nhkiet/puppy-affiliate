<?php
/**
 * ACF field đăng ký trong code.
 *
 * - Group "Thiết lập bài viết": `breadcrumb_title` (tiêu đề ngắn cuối breadcrumb, inc/post-header.php),
 *   `related_posts` (chọn tay bài liên quan), `cta_pattern` (Synced Pattern CTA riêng) — inc/post-related.php.
 *   Nhãn xanh trên tiêu đề lấy từ chuyên mục, không phải field.
 * - Group "Tùy chọn bài viết" (sidebar): `hide_disclosure` — ẩn ghi chú affiliate (inc/post-disclosure.php),
 *   `hide_toc` — ẩn mục lục (inc/post-toc.php), `hide_author_box` — ẩn hộp tác giả (inc/post-author-box.php),
 *   `hide_related` / `hide_cta` — ẩn bài liên quan / CTA cuối bài (inc/post-related.php) cho riêng một bài. Hiện trên mọi post type public (trừ attachment).
 * - Group "Trang chuyên mục" (sidebar, chỉ Post): `pin_featured` — ghim làm bài nổi bật dùng chung cho trang hub + mọi chuyên mục,
 *   `key_points` — danh sách ✓ khi là bài nổi bật (mỗi dòng một ý), `short_note` — dòng phụ ở
 *   "Read in This Order" (inc/archive-hub.php).
 * - Group "Hộp tác giả" (Users → Profile): `author_headline` — dòng chức danh đầy đủ ở hộp tác giả cuối bài.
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
			'title'      => __( 'Thiết lập bài viết', 'puppy' ),
			'fields'     => array(
				array(
					'key'          => 'field_puppy_breadcrumb_title',
					'label'        => __( 'Tiêu đề ngắn (breadcrumb)', 'puppy' ),
					'name'         => 'breadcrumb_title',
					'type'         => 'text',
					'instructions' => __( 'Hiện ở cuối breadcrumb. Để trống = tiêu đề bài.', 'puppy' ),
				),
				array(
					'key'           => 'field_puppy_related_posts',
					'label'         => __( 'Bài liên quan (chọn tay)', 'puppy' ),
					'name'          => 'related_posts',
					'type'          => 'relationship',
					'instructions'  => __( 'Để trống = tự lấy bài mới nhất cùng chuyên mục. Số bài hiện chỉnh ở Appearance → Customize → Bài viết.', 'puppy' ),
					'post_type'     => array( 'post' ),
					'post_status'   => array( 'publish' ),
					'filters'       => array( 'search', 'taxonomy' ),
					'return_format' => 'id',
					'max'           => 6,
				),
				array(
					'key'           => 'field_puppy_cta_pattern',
					'label'         => __( 'CTA cuối bài (pattern riêng)', 'puppy' ),
					'name'          => 'cta_pattern',
					'type'          => 'post_object',
					'instructions'  => __( 'Chọn Synced Pattern khác cho bài này. Để trống = pattern mặc định ở Appearance → Customize → Bài viết.', 'puppy' ),
					'post_type'     => array( 'wp_block' ),
					'post_status'   => array( 'publish' ),
					'allow_null'    => 1,
					'return_format' => 'id',
					'ui'            => 1,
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
				array(
					'key'           => 'field_puppy_hide_author_box',
					'label'         => __( 'Ẩn hộp tác giả', 'puppy' ),
					'name'          => 'hide_author_box',
					'type'          => 'true_false',
					'instructions'  => __( 'Ẩn thông tin tác giả ở cuối bài.', 'puppy' ),
					'ui'            => 1,
					'default_value' => 0,
				),
				array(
					'key'           => 'field_puppy_hide_related',
					'label'         => __( 'Ẩn bài liên quan', 'puppy' ),
					'name'          => 'hide_related',
					'type'          => 'true_false',
					'instructions'  => __( 'Ẩn “Continue Reading…” cuối bài.', 'puppy' ),
					'ui'            => 1,
					'default_value' => 0,
				),
				array(
					'key'           => 'field_puppy_hide_cta',
					'label'         => __( 'Ẩn CTA cuối bài', 'puppy' ),
					'name'          => 'hide_cta',
					'type'          => 'true_false',
					'ui'            => 1,
					'default_value' => 0,
				),
			),
			'location' => $location,
			'position' => 'side',
			'style'    => 'default',
		)
	);

	acf_add_local_field_group(
		array(
			'key'        => 'group_puppy_post_archive',
			'title'      => __( 'Trang chuyên mục', 'puppy' ),
			'fields'     => array(
				array(
					'key'           => 'field_puppy_pin_featured',
					'label'         => __( 'Ghim làm bài nổi bật', 'puppy' ),
					'name'          => 'pin_featured',
					'type'          => 'true_false',
					'instructions'  => __( 'Hiện bài này ở ô nổi bật đầu trang hub và MỌI trang chuyên mục (dùng chung). Bài không hiện lại trong danh sách bên dưới ở chuyên mục chứa nó. Nhiều bài cùng ghim thì bài mới nhất được chọn; chưa ghim bài nào thì mỗi trang lấy bài mới nhất của nó.', 'puppy' ),
					'ui'            => 1,
					'default_value' => 0,
				),
				array(
					'key'          => 'field_puppy_key_points',
					'label'        => __( 'Điểm chính (✓)', 'puppy' ),
					'name'         => 'key_points',
					'type'         => 'textarea',
					'instructions' => __( 'Mỗi dòng một ý, hiện dạng danh sách ✓ khi bài là bài nổi bật.', 'puppy' ),
					'rows'         => 4,
					'new_lines'    => '',
				),
				array(
					'key'          => 'field_puppy_short_note',
					'label'        => __( 'Ghi chú ngắn', 'puppy' ),
					'name'         => 'short_note',
					'type'         => 'text',
					'instructions' => __( 'Dòng phụ ở “Read in This Order”, ví dụ “8–14 week interval chart”.', 'puppy' ),
				),
			),
			'location'   => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'post',
					),
				),
			),
			'menu_order' => 10,
			'position'   => 'side',
			'style'      => 'default',
		)
	);

	acf_add_local_field_group(
		array(
			'key'      => 'group_puppy_author_box',
			'title'    => __( 'Hộp tác giả (cuối bài viết)', 'puppy' ),
			'fields'   => array(
				array(
					'key'          => 'field_puppy_author_headline',
					'label'        => __( 'Dòng chức danh đầy đủ', 'puppy' ),
					'name'         => 'author_headline',
					'type'         => 'text',
					'instructions' => __( 'Ví dụ “Certified Professional Dog Trainer • 11+ Years in Early Puppy Development”. Để trống = dùng chức danh ngắn (author_credential). Đoạn giới thiệu lấy từ “Biographical Info”, ảnh lấy từ “Profile Picture”.', 'puppy' ),
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'user_form',
						'operator' => '==',
						'value'    => 'all',
					),
				),
			),
			'style'    => 'default',
		)
	);
}
add_action( 'init', 'puppy_register_acf_post_fields', 20 );
