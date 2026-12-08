<?php
/**
 * Shortcode `[puppy_form id="123"]` — chèn form (inc/forms/forms.php) vào trang / bài / widget.
 *
 * Tham số: id (bắt buộc), style (card | plain, trống = theo cài đặt form), class (thêm class).
 * Render bằng component template-parts/components/form.php.
 *
 * @package puppy
 */

/**
 * Render form.
 *
 * @param array|string $atts Tham số shortcode.
 * @return string
 */
function puppy_form_shortcode( $atts ) {
	static $instance = 0;

	$atts    = shortcode_atts(
		array(
			'id'    => 0,
			'style' => '',
			'class' => '',
		),
		$atts,
		'puppy_form'
	);
	$form_id = absint( $atts['id'] );

	if ( ! $form_id || ! puppy_form_is_valid( $form_id ) ) {
		return current_user_can( 'edit_pages' )
			? '<p class="form-error-box">' . esc_html__( 'Puppy Form: không tìm thấy form (kiểm tra id trong shortcode, form phải đã Publish).', 'puppy' ) . '</p>'
			: '';
	}

	$fields = puppy_form_get_fields( $form_id );
	if ( ! $fields ) {
		return '';
	}

	++$instance;
	$settings = puppy_form_get_settings( $form_id );
	$style    = in_array( $atts['style'], array( 'card', 'plain' ), true ) ? $atts['style'] : $settings['style'];

	// Kết quả lần gửi không dùng JS (redirect từ admin-post.php).
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- chỉ đọc trạng thái hiển thị.
	$status  = '';
	$message = '';
	$errors  = array();
	$values  = array();

	if ( isset( $_GET['puppy_form_sent'] ) && absint( $_GET['puppy_form_sent'] ) === $form_id ) {
		$status = 'success';
	} elseif ( isset( $_GET['puppy_form_error'] ) ) {
		$saved = get_transient( 'puppy_form_error_' . sanitize_key( wp_unslash( $_GET['puppy_form_error'] ) ) );
		if ( is_array( $saved ) && (int) $saved['form_id'] === $form_id ) {
			$status  = $saved['errors'] ? 'invalid' : 'error';
			$message = (string) $saved['message'];
			$errors  = (array) $saved['errors'];
			$values  = (array) $saved['values'];
		}
	}
	// phpcs:enable

	$request = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
	$page    = remove_query_arg( array( 'puppy_form_sent', 'puppy_form_error' ), $request );

	ob_start();
	get_template_part(
		'template-parts/components/form',
		null,
		array(
			'form_id'         => $form_id,
			'uid'             => 'puppy-form-' . $form_id . ( $instance > 1 ? '-' . $instance : '' ),
			'fields'          => $fields,
			'submit_text'     => $settings['submit_text'],
			'style'           => $style,
			'action_url'      => admin_url( 'admin-post.php' ),
			'ajax_url'        => admin_url( 'admin-ajax.php' ),
			'nonce'           => wp_create_nonce( 'puppy_form_submit_' . $form_id ),
			'referer'         => $page,
			'status'          => $status,
			'message'         => $message,
			'success_message' => $settings['success_message'],
			'errors'          => $errors,
			'values'          => $values,
			'class'           => sanitize_html_class( $atts['class'] ),
		)
	);

	return (string) ob_get_clean();
}
add_shortcode( 'puppy_form', 'puppy_form_shortcode' );
