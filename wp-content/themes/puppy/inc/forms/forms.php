<?php
/**
 * Form builder đơn giản của theme (không cần plugin).
 *
 * - Quản lý ở admin menu "Forms" (post type `puppy_form`): mỗi form = tiêu đề + danh sách field
 *   (thêm / xóa / sửa / sắp xếp trong meta box — inc/forms/admin.php, js/admin/form-builder.js)
 *   + cài đặt (text nút gửi, thông báo thành công, email nhận, tiêu đề email).
 * - Chèn vào trang / bài: shortcode `[puppy_form id="123"]` (inc/forms/shortcode.php).
 * - Gửi form: AJAX (src/js/components/form.js) hoặc POST thường khi không có JS (inc/forms/submit.php);
 *   lưu thành "Entries" (post type `puppy_form_entry`) và gửi email thông báo.
 * - Markup: component template-parts/components/form.php, style src/css/puppy-form.css (dùng class form
 *   dùng chung của src/css/forms.css).
 *
 * File này: đăng ký post type, kiểu field, đọc / chuẩn hóa field và cài đặt.
 *
 * @package puppy
 */

/**
 * Post type form + entry.
 */
function puppy_forms_register_post_types() {
	register_post_type(
		'puppy_form',
		array(
			'labels'          => array(
				'name'               => __( 'Forms', 'puppy' ),
				'singular_name'      => __( 'Form', 'puppy' ),
				'menu_name'          => __( 'Forms', 'puppy' ),
				'all_items'          => __( 'Tất cả form', 'puppy' ),
				'add_new'            => __( 'Thêm form', 'puppy' ),
				'add_new_item'       => __( 'Thêm form mới', 'puppy' ),
				'edit_item'          => __( 'Sửa form', 'puppy' ),
				'new_item'           => __( 'Form mới', 'puppy' ),
				'search_items'       => __( 'Tìm form', 'puppy' ),
				'not_found'          => __( 'Chưa có form nào.', 'puppy' ),
				'not_found_in_trash' => __( 'Không có form trong thùng rác.', 'puppy' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'show_in_rest'    => false,
			'menu_position'   => 26,
			'menu_icon'       => 'dashicons-feedback',
			'supports'        => array( 'title' ),
			'capability_type' => 'page',
			'map_meta_cap'    => true,
			'rewrite'         => false,
			'query_var'       => false,
		)
	);

	register_post_type(
		'puppy_form_entry',
		array(
			'labels'          => array(
				'name'          => __( 'Entries', 'puppy' ),
				'singular_name' => __( 'Entry', 'puppy' ),
				'menu_name'     => __( 'Entries', 'puppy' ),
				'all_items'     => __( 'Entries', 'puppy' ),
				'edit_item'     => __( 'Xem entry', 'puppy' ),
				'search_items'  => __( 'Tìm entry', 'puppy' ),
				'not_found'     => __( 'Chưa có entry nào.', 'puppy' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => 'edit.php?post_type=puppy_form',
			'show_in_rest'    => false,
			'supports'        => array( 'title' ),
			'capability_type' => 'page',
			'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'    => true,
			'rewrite'         => false,
			'query_var'       => false,
		)
	);
}
add_action( 'init', 'puppy_forms_register_post_types' );

/**
 * Kiểu field hỗ trợ: type => nhãn (admin).
 *
 * @return array<string,string>
 */
function puppy_form_field_types() {
	return array(
		'text'     => __( 'Text', 'puppy' ),
		'email'    => __( 'Email', 'puppy' ),
		'tel'      => __( 'Số điện thoại', 'puppy' ),
		'url'      => __( 'URL', 'puppy' ),
		'number'   => __( 'Số', 'puppy' ),
		'textarea' => __( 'Đoạn văn (textarea)', 'puppy' ),
		'select'   => __( 'Dropdown (select)', 'puppy' ),
		'radio'    => __( 'Chọn một (radio)', 'puppy' ),
		'checkbox' => __( 'Checkbox (không có lựa chọn = 1 ô đồng ý)', 'puppy' ),
	);
}

/**
 * Field mặc định của form mới (theo thiết kế "Contact Us").
 *
 * @return array[]
 */
function puppy_form_default_fields() {
	return array(
		array(
			'key'      => 'your_name',
			'type'     => 'text',
			'label'    => 'Your Name',
			'required' => true,
		),
		array(
			'key'      => 'email',
			'type'     => 'email',
			'label'    => 'Email Address',
			'required' => true,
		),
		array(
			'key'   => 'topic',
			'type'  => 'text',
			'label' => 'Topic',
		),
		array(
			'key'         => 'message',
			'type'        => 'textarea',
			'label'       => 'Message',
			'placeholder' => 'Hello! Love the 8-week schedule—could you add a winter rain checklist?',
			'required'    => true,
		),
	);
}

/**
 * Chuẩn hóa danh sách field (từ JSON admin hoặc meta).
 *
 * Mỗi field: key (a-z0-9_, duy nhất), type, label, placeholder, help, required, options (mảng), width (full|half).
 *
 * @param mixed $fields Danh sách thô.
 * @return array[]
 */
function puppy_form_sanitize_fields( $fields ) {
	$types = puppy_form_field_types();
	$clean = array();
	$keys  = array();

	foreach ( (array) $fields as $field ) {
		if ( ! is_array( $field ) ) {
			continue;
		}

		$type  = isset( $field['type'], $types[ $field['type'] ] ) ? $field['type'] : 'text';
		$label = sanitize_text_field( (string) ( $field['label'] ?? '' ) );
		$key   = sanitize_key( str_replace( '-', '_', (string) ( $field['key'] ?? '' ) ) );

		if ( '' === $key ) {
			$key = sanitize_key( str_replace( '-', '_', sanitize_title( $label ) ) );
		}
		if ( '' === $key ) {
			$key = 'field';
		}

		$base = $key;
		$i    = 2;
		while ( isset( $keys[ $key ] ) ) {
			$key = $base . '_' . $i;
			++$i;
		}
		$keys[ $key ] = true;

		$options = $field['options'] ?? array();
		if ( is_string( $options ) ) {
			$options = preg_split( '/\r\n|\r|\n/', $options );
		}
		$options = array_values( array_filter( array_map( 'sanitize_text_field', (array) $options ), 'strlen' ) );

		$clean[] = array(
			'key'         => $key,
			'type'        => $type,
			'label'       => $label,
			'placeholder' => sanitize_text_field( (string) ( $field['placeholder'] ?? '' ) ),
			'help'        => sanitize_text_field( (string) ( $field['help'] ?? '' ) ),
			'required'    => ! empty( $field['required'] ),
			'options'     => in_array( $type, array( 'select', 'radio', 'checkbox' ), true ) ? $options : array(),
			'width'       => 'half' === ( $field['width'] ?? '' ) ? 'half' : 'full',
		);
	}

	return $clean;
}

/**
 * Field của form.
 *
 * @param int $form_id ID form.
 * @return array[]
 */
function puppy_form_get_fields( $form_id ) {
	$fields = get_post_meta( $form_id, '_puppy_form_fields', true );

	return is_array( $fields ) ? puppy_form_sanitize_fields( $fields ) : array();
}

/**
 * Cài đặt mặc định.
 *
 * @return array
 */
function puppy_form_default_settings() {
	return array(
		'submit_text'     => 'Send Message',
		'success_message' => 'Thanks! Your message has been sent. We usually reply within 2 business days.',
		'email_to'        => '',
		'email_subject'   => '[{site}] New message from {form}',
		'style'           => 'card',
	);
}

/**
 * Cài đặt của form.
 *
 * @param int $form_id ID form.
 * @return array
 */
function puppy_form_get_settings( $form_id ) {
	$settings = get_post_meta( $form_id, '_puppy_form_settings', true );

	return wp_parse_args( is_array( $settings ) ? $settings : array(), puppy_form_default_settings() );
}

/**
 * Danh sách email nhận thông báo (trống = email quản trị).
 *
 * @param array $settings Cài đặt form.
 * @return string[]
 */
function puppy_form_recipients( $settings ) {
	$emails = array_filter( array_map( 'sanitize_email', array_map( 'trim', explode( ',', (string) $settings['email_to'] ) ) ), 'is_email' );

	return $emails ? array_values( $emails ) : array( get_option( 'admin_email' ) );
}

/**
 * Form có tồn tại và đã xuất bản.
 *
 * @param int $form_id ID form.
 * @return bool
 */
function puppy_form_is_valid( $form_id ) {
	$form = get_post( $form_id );

	return $form && 'puppy_form' === $form->post_type && 'publish' === $form->post_status;
}
