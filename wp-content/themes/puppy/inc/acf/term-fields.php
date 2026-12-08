<?php
/**
 * ACF field của trang hub và chuyên mục, đăng ký trong code (dùng ở inc/archive-hub.php).
 *
 * - Group "Trang hub (tất cả bài)": hiện khi sửa **Posts page** (Settings → Reading), ví dụ trang
 *   "Housebreaking Guides". Tiêu đề trang = tên ngắn (breadcrumb, "All …"); H1 nhập ở `hub_title`.
 * - Group "Trang chuyên mục": Posts → Categories → sửa chuyên mục. Để trống field nào thì lấy
 *   của trang hub (trừ tiêu đề; mô tả = Description của chuyên mục).
 *
 * @package puppy
 */

/**
 * Danh sách field dùng chung cho 2 group.
 *
 * @param string $prefix Tiền tố key field (phải khác nhau giữa 2 group).
 * @param bool   $is_hub true = trang hub, false = chuyên mục.
 * @return array
 */
function puppy_hub_acf_fields( $prefix, $is_hub ) {
	$inherit = $is_hub ? '' : ' ' . __( 'Để trống = dùng của trang hub.', 'puppy' );

	$fields = array(
		array(
			'key'          => $prefix . 'title',
			'label'        => __( 'Tiêu đề trang (H1)', 'puppy' ),
			'name'         => 'hub_title',
			'type'         => 'text',
			'instructions' => $is_hub
				? __( 'Ví dụ “Housebreaking Schedules & Indoor Accident Guides”. Để trống = tiêu đề trang.', 'puppy' )
				: __( 'Để trống = tên chuyên mục. Mô tả dưới H1 = Description của chuyên mục.', 'puppy' ),
		),
	);

	if ( $is_hub ) {
		$fields[] = array(
			'key'          => $prefix . 'description',
			'label'        => __( 'Mô tả dưới H1', 'puppy' ),
			'name'         => 'hub_description',
			'type'         => 'textarea',
			'rows'         => 3,
			'new_lines'    => '',
			'instructions' => __( 'Ví dụ “Practical, reward-based field guides organized by your puppy’s developmental stage…”.', 'puppy' ),
		);
	}

	$fields = array_merge(
		$fields,
		array(
			array(
				'key'          => $prefix . 'count_label',
				'label'        => __( 'Nhãn số bài', 'puppy' ),
				'name'         => 'count_label',
				'type'         => 'text',
				'instructions' => __( '{count} = số bài, ví dụ “{count} Step-by-Step Guides”. Để trống = mặc định trong Customize → Trang chuyên mục.', 'puppy' ) . ( $is_hub ? '' : ' ' . __( 'Cũng dùng ở thẻ “Explore Related … Hubs”.', 'puppy' ) ),
			),
			array(
				'key'          => $prefix . 'standard',
				'label'        => __( 'Training Standard', 'puppy' ),
				'name'         => 'hub_standard',
				'type'         => 'text',
				'instructions' => __( 'Ví dụ “100% Fear-Free & Humane”.', 'puppy' ) . $inherit,
			),
			array(
				'key'          => $prefix . 'link_text',
				'label'        => __( 'Link ở header: text', 'puppy' ),
				'name'         => 'hub_link_text',
				'type'         => 'text',
				'instructions' => __( 'Ví dụ “Open Daily Schedule Tool”. Cần cả text và trang.', 'puppy' ) . $inherit,
			),
			array(
				'key'           => $prefix . 'link_page',
				'label'         => __( 'Link ở header: trang', 'puppy' ),
				'name'          => 'hub_link_page',
				'type'          => 'post_object',
				'post_type'     => array( 'page' ),
				'post_status'   => array( 'publish' ),
				'allow_null'    => 1,
				'return_format' => 'id',
				'ui'            => 1,
			),
		)
	);

	if ( $is_hub ) {
		$fields[] = array(
			'key'           => $prefix . 'tabs',
			'label'         => __( 'Tab chuyên mục', 'puppy' ),
			'name'          => 'hub_tabs',
			'type'          => 'taxonomy',
			'taxonomy'      => 'category',
			'field_type'    => 'multi_select',
			'instructions'  => __( 'Chọn và sắp xếp chuyên mục hiện thành tab sau “All Guides”. Để trống = mọi chuyên mục cấp 1 (theo tên). Chuyên mục chưa có bài tự ẩn.', 'puppy' ),
			'allow_null'    => 1,
			'add_term'      => 0,
			'save_terms'    => 0,
			'load_terms'    => 0,
			'return_format' => 'id',
		);
	}

	$fields = array_merge(
		$fields,
		array(
			array(
				'key'           => $prefix . 'reading_order',
				'label'         => __( 'Read in This Order', 'puppy' ),
				'name'          => 'reading_order',
				'type'          => 'relationship',
				'instructions'  => __( 'Chọn và sắp xếp bài cho khối “New Puppy? Read in This Order” ở cột phải.', 'puppy' ) . ( $is_hub ? ' ' . __( 'Để trống = 3 bài đăng sớm nhất.', 'puppy' ) : $inherit ),
				'post_type'     => array( 'post' ),
				'post_status'   => array( 'publish' ),
				'filters'       => array( 'search', 'taxonomy' ),
				'return_format' => 'id',
				'max'           => 5,
			),
			array(
				'key'          => $prefix . 'related_cards',
				'label'        => __( 'Explore Related Hubs — thẻ', 'puppy' ),
				'name'         => 'related_cards',
				'type'         => 'repeater',
				'instructions' => __( 'Các thẻ ở section “Explore Related Puppy Training Hubs” cuối trang (tối đa 3). Bấm “Thêm thẻ”, nhập từng thẻ; kéo để đổi thứ tự.', 'puppy' ) . ( $is_hub ? ' ' . __( 'Để trống = tự lấy 3 chuyên mục khác (tên + Description).', 'puppy' ) : $inherit ),
				'layout'       => 'block',
				'max'          => 3,
				'button_label' => __( 'Thêm thẻ', 'puppy' ),
				'collapsed'    => $prefix . 'card_title',
				'sub_fields'   => array(
					array(
						'key'          => $prefix . 'card_label',
						'label'        => __( 'Dòng nhỏ phía trên', 'puppy' ),
						'name'         => 'label',
						'type'         => 'text',
						'instructions' => __( 'Ví dụ “9 Practical Guides”.', 'puppy' ),
						'wrapper'      => array( 'width' => '50' ),
					),
					array(
						'key'      => $prefix . 'card_title',
						'label'    => __( 'Tiêu đề', 'puppy' ),
						'name'     => 'title',
						'type'     => 'text',
						'required' => 1,
						'wrapper'  => array( 'width' => '50' ),
					),
					array(
						'key'       => $prefix . 'card_text',
						'label'     => __( 'Mô tả', 'puppy' ),
						'name'      => 'text',
						'type'      => 'textarea',
						'rows'      => 3,
						'new_lines' => '',
					),
					array(
						'key'          => $prefix . 'card_link_text',
						'label'        => __( 'Text link', 'puppy' ),
						'name'         => 'link_text',
						'type'         => 'text',
						'instructions' => __( 'Ví dụ “Explore Crate Guides”.', 'puppy' ),
						'wrapper'      => array( 'width' => '50' ),
					),
					array(
						'key'          => $prefix . 'card_url',
						'label'        => __( 'Link (URL)', 'puppy' ),
						'name'         => 'url',
						'type'         => 'url',
						'instructions' => __( 'Dán đường dẫn trang muốn mở, ví dụ trang chuyên mục.', 'puppy' ),
						'wrapper'      => array( 'width' => '50' ),
					),
				),
			),
		)
	);

	$fields[] = array(
		'key'           => $prefix . 'cta_pattern',
		'label'         => __( 'CTA cuối trang (pattern riêng)', 'puppy' ),
		'name'          => 'cta_pattern',
		'type'          => 'post_object',
		'instructions'  => __( 'Synced Pattern.', 'puppy' ) . ( $is_hub ? ' ' . __( 'Để trống = pattern / CTA mặc định ở Customize → Trang chuyên mục.', 'puppy' ) : $inherit ),
		'post_type'     => array( 'wp_block' ),
		'post_status'   => array( 'publish' ),
		'allow_null'    => 1,
		'return_format' => 'id',
		'ui'            => 1,
	);

	$fields[] = array(
		'key'           => $prefix . 'hide_cta',
		'label'         => __( 'Ẩn CTA cuối trang', 'puppy' ),
		'name'          => 'hide_cta',
		'type'          => 'true_false',
		'ui'            => 1,
		'default_value' => 0,
	);

	return $fields;
}

/**
 * Đăng ký field group của trang hub và chuyên mục.
 */
function puppy_register_acf_term_fields() {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}

	acf_add_local_field_group(
		array(
			'key'        => 'group_puppy_hub_page',
			'title'      => __( 'Trang hub (tất cả bài)', 'puppy' ),
			'fields'     => puppy_hub_acf_fields( 'field_puppy_hubpage_', true ),
			'location'   => array(
				array(
					array(
						'param'    => 'page_type',
						'operator' => '==',
						'value'    => 'posts_page',
					),
				),
			),
			'menu_order' => 0,
			'style'      => 'default',
		)
	);

	acf_add_local_field_group(
		array(
			'key'      => 'group_puppy_category_hub',
			'title'    => __( 'Trang chuyên mục', 'puppy' ),
			'fields'   => puppy_hub_acf_fields( 'field_puppy_hub_', false ),
			'location' => array(
				array(
					array(
						'param'    => 'taxonomy',
						'operator' => '==',
						'value'    => 'category',
					),
				),
			),
			'style'    => 'default',
		)
	);
}
add_action( 'init', 'puppy_register_acf_term_fields', 20 );
