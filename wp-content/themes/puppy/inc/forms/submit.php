<?php
/**
 * Xử lý gửi form (inc/forms/forms.php).
 *
 * - AJAX: admin-ajax.php?action=puppy_form_submit (src/js/components/form.js) → JSON.
 * - Không có JS: POST tới admin-post.php → redirect về trang cũ kèm trạng thái
 *   (thành công: ?puppy_form_sent=<id>; lỗi: ?puppy_form_error=<token>, lỗi + giá trị lưu transient 10 phút).
 * Chống spam: nonce + ô honeypot ẩn (`puppy_hp`) + thời gian điền tối thiểu 2 giây (`puppy_ts`).
 * Thành công: lưu entry (post type puppy_form_entry) + gửi email (wp_mail, Reply-To = field email đầu tiên).
 *
 * @package puppy
 */

/**
 * Kiểm tra dữ liệu gửi lên.
 *
 * @param array $fields Field của form.
 * @param array $input  Dữ liệu thô `puppy_fields` (đã wp_unslash).
 * @return array{0: array, 1: array} [ giá trị đã làm sạch (key => string|array), lỗi (key => thông báo) ]
 */
function puppy_form_validate( $fields, $input ) {
	$values = array();
	$errors = array();

	foreach ( $fields as $field ) {
		$key   = $field['key'];
		$raw   = $input[ $key ] ?? '';
		$label = '' !== $field['label'] ? $field['label'] : __( 'This field', 'puppy' );

		switch ( $field['type'] ) {
			case 'textarea':
				$value = sanitize_textarea_field( is_string( $raw ) ? $raw : '' );
				$value = mb_substr( $value, 0, 5000 );
				break;

			case 'checkbox':
				if ( $field['options'] ) {
					$value = array_values( array_intersect( $field['options'], array_map( 'sanitize_text_field', (array) $raw ) ) );
				} else {
					$value = '' !== ( is_string( $raw ) ? $raw : '' ) ? __( 'Yes', 'puppy' ) : '';
				}
				break;

			case 'select':
			case 'radio':
				$value = sanitize_text_field( is_string( $raw ) ? $raw : '' );
				if ( '' !== $value && ! in_array( $value, $field['options'], true ) ) {
					$value = '';
				}
				break;

			default:
				$value = mb_substr( sanitize_text_field( is_string( $raw ) ? $raw : '' ), 0, 500 );
		}

		$values[ $key ] = $value;
		$empty          = is_array( $value ) ? ! $value : '' === $value;

		if ( $empty ) {
			if ( $field['required'] ) {
				/* translators: %s: field label. */
				$errors[ $key ] = sprintf( __( '%s is required.', 'puppy' ), $label );
			}
			continue;
		}

		if ( 'email' === $field['type'] && ! is_email( $value ) ) {
			$errors[ $key ] = __( 'Please enter a valid email address.', 'puppy' );
		} elseif ( 'url' === $field['type'] && ! wp_http_validate_url( $value ) ) {
			$errors[ $key ] = __( 'Please enter a valid URL (starting with https://).', 'puppy' );
		} elseif ( 'number' === $field['type'] && ! is_numeric( $value ) ) {
			$errors[ $key ] = __( 'Please enter a number.', 'puppy' );
		} elseif ( 'tel' === $field['type'] && ! preg_match( '/^[0-9+().\s-]{6,30}$/', $value ) ) {
			$errors[ $key ] = __( 'Please enter a valid phone number.', 'puppy' );
		}
	}

	return array( $values, $errors );
}

/**
 * Xử lý một lần gửi (dùng chung AJAX và POST thường).
 *
 * @return array{status: string, form_id: int, message?: string, errors?: array, values?: array}
 *         status: success | invalid | error
 */
function puppy_form_handle_submission() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce kiểm tra ngay bên dưới theo form_id.
	$form_id = isset( $_POST['puppy_form_id'] ) ? absint( $_POST['puppy_form_id'] ) : 0;
	$nonce   = isset( $_POST['puppy_form_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['puppy_form_nonce'] ) ) : '';
	$hp      = isset( $_POST['puppy_hp'] ) ? sanitize_text_field( wp_unslash( $_POST['puppy_hp'] ) ) : '';
	$ts      = isset( $_POST['puppy_ts'] ) ? absint( $_POST['puppy_ts'] ) : 0;
	$input   = isset( $_POST['puppy_fields'] ) && is_array( $_POST['puppy_fields'] ) ? wp_unslash( $_POST['puppy_fields'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- làm sạch theo kiểu field trong puppy_form_validate().
	// phpcs:enable

	if ( ! $form_id || ! puppy_form_is_valid( $form_id ) ) {
		return array(
			'status'  => 'error',
			'form_id' => $form_id,
			'message' => __( 'This form is no longer available.', 'puppy' ),
		);
	}

	if ( ! wp_verify_nonce( $nonce, 'puppy_form_submit_' . $form_id ) ) {
		return array(
			'status'  => 'error',
			'form_id' => $form_id,
			'message' => __( 'Your session has expired. Please reload the page and try again.', 'puppy' ),
		);
	}

	$settings = puppy_form_get_settings( $form_id );

	// Bot: điền ô ẩn hoặc gửi quá nhanh → giả như thành công, không lưu.
	if ( '' !== $hp || ( $ts && time() - $ts < 2 ) ) {
		return array(
			'status'  => 'success',
			'form_id' => $form_id,
			'message' => $settings['success_message'],
		);
	}

	$fields = puppy_form_get_fields( $form_id );

	list( $values, $errors ) = puppy_form_validate( $fields, $input );

	if ( $errors ) {
		return array(
			'status'  => 'invalid',
			'form_id' => $form_id,
			'message' => __( 'Quick fix needed', 'puppy' ),
			'errors'  => $errors,
			'values'  => $values,
		);
	}

	puppy_form_save_entry( $form_id, $fields, $values );
	puppy_form_send_email( $form_id, $fields, $values, $settings );

	/**
	 * Sau khi form gửi thành công.
	 *
	 * @param int   $form_id ID form.
	 * @param array $values  Giá trị đã làm sạch (key => value).
	 * @param array $fields  Field của form.
	 */
	do_action( 'puppy_form_submitted', $form_id, $values, $fields );

	return array(
		'status'  => 'success',
		'form_id' => $form_id,
		'message' => $settings['success_message'],
	);
}

/**
 * Dữ liệu entry dạng danh sách nhãn / giá trị.
 *
 * @param array $fields Field của form.
 * @param array $values Giá trị.
 * @return array[] Mỗi mục { key, label, value }.
 */
function puppy_form_entry_rows( $fields, $values ) {
	$rows = array();

	foreach ( $fields as $field ) {
		$value  = $values[ $field['key'] ] ?? '';
		$rows[] = array(
			'key'   => $field['key'],
			'label' => '' !== $field['label'] ? $field['label'] : $field['key'],
			'value' => is_array( $value ) ? implode( ', ', $value ) : (string) $value,
		);
	}

	return $rows;
}

/**
 * Lưu entry.
 *
 * @param int   $form_id ID form.
 * @param array $fields  Field.
 * @param array $values  Giá trị.
 * @return int ID entry (0 nếu lỗi).
 */
function puppy_form_save_entry( $form_id, $fields, $values ) {
	$rows    = puppy_form_entry_rows( $fields, $values );
	$summary = '';

	foreach ( $rows as $row ) {
		if ( '' !== $row['value'] ) {
			$summary = $row['value'];
			break;
		}
	}

	$entry_id = wp_insert_post(
		array(
			'post_type'   => 'puppy_form_entry',
			'post_status' => 'publish',
			'post_parent' => $form_id,
			'post_title'  => wp_trim_words( get_the_title( $form_id ) . ' – ' . $summary, 12, '…' ),
		),
		true
	);

	if ( is_wp_error( $entry_id ) ) {
		return 0;
	}

	update_post_meta( $entry_id, '_puppy_entry_rows', $rows );
	update_post_meta( $entry_id, '_puppy_entry_page', esc_url_raw( wp_get_referer() ? wp_get_referer() : '' ) );

	return (int) $entry_id;
}

/**
 * Gửi email thông báo.
 *
 * @param int   $form_id  ID form.
 * @param array $fields   Field.
 * @param array $values   Giá trị.
 * @param array $settings Cài đặt form.
 * @return bool
 */
function puppy_form_send_email( $form_id, $fields, $values, $settings ) {
	$site    = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$form    = wp_specialchars_decode( get_the_title( $form_id ), ENT_QUOTES );
	$subject = strtr(
		(string) $settings['email_subject'],
		array(
			'{site}' => $site,
			'{form}' => $form,
		)
	);

	$lines = array();
	foreach ( puppy_form_entry_rows( $fields, $values ) as $row ) {
		$lines[] = $row['label'] . ":\n" . ( '' !== $row['value'] ? $row['value'] : '—' ) . "\n";
	}
	$referer = wp_get_referer();
	if ( $referer ) {
		$lines[] = __( 'Page:', 'puppy' ) . ' ' . $referer;
	}

	$headers = array();
	foreach ( $fields as $field ) {
		if ( 'email' === $field['type'] && ! empty( $values[ $field['key'] ] ) && is_email( $values[ $field['key'] ] ) ) {
			$headers[] = 'Reply-To: ' . $values[ $field['key'] ];
			break;
		}
	}

	return wp_mail( puppy_form_recipients( $settings ), $subject, implode( "\n", $lines ), $headers );
}

/**
 * AJAX.
 */
function puppy_form_ajax_submit() {
	$result = puppy_form_handle_submission();
	$data   = array(
		'message' => $result['message'] ?? '',
		'errors'  => $result['errors'] ?? array(),
	);

	if ( 'success' === $result['status'] ) {
		wp_send_json_success( $data );
	}

	wp_send_json_error( $data, 'error' === $result['status'] ? 403 : 422 );
}
add_action( 'wp_ajax_puppy_form_submit', 'puppy_form_ajax_submit' );
add_action( 'wp_ajax_nopriv_puppy_form_submit', 'puppy_form_ajax_submit' );

/**
 * POST thường (không có JS): redirect về trang gửi.
 */
function puppy_form_post_submit() {
	$result   = puppy_form_handle_submission();
	$redirect = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	$redirect = remove_query_arg( array( 'puppy_form_sent', 'puppy_form_error' ), $redirect );
	$anchor   = '#puppy-form-' . (int) $result['form_id'];

	if ( 'success' === $result['status'] ) {
		wp_safe_redirect( add_query_arg( 'puppy_form_sent', (int) $result['form_id'], $redirect ) . $anchor );
		exit;
	}

	$token = wp_generate_password( 12, false );
	set_transient(
		'puppy_form_error_' . $token,
		array(
			'form_id' => (int) $result['form_id'],
			'message' => $result['message'] ?? '',
			'errors'  => $result['errors'] ?? array(),
			'values'  => $result['values'] ?? array(),
		),
		10 * MINUTE_IN_SECONDS
	);

	wp_safe_redirect( add_query_arg( 'puppy_form_error', $token, $redirect ) . $anchor );
	exit;
}
add_action( 'admin_post_puppy_form_submit', 'puppy_form_post_submit' );
add_action( 'admin_post_nopriv_puppy_form_submit', 'puppy_form_post_submit' );
