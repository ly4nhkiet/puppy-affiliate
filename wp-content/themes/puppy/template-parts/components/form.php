<?php
/**
 * Component: Form (form builder của theme — inc/forms/).
 *
 * Gọi (thường qua shortcode [puppy_form id="…"] — inc/forms/shortcode.php):
 *
 * get_template_part( 'template-parts/components/form', null, array(
 *     'form_id'     => 123,
 *     'uid'         => 'puppy-form-123',       // id HTML duy nhất trên trang (cũng là anchor sau khi gửi)
 *     'fields'      => array( array( 'key' => 'email', 'type' => 'email', 'label' => 'Email Address', 'required' => true, … ) ),
 *     'submit_text' => 'Send Message',
 *     'style'       => 'card',                  // card (nền paper-stone, viền, bo góc) | plain
 *     'action_url'  => admin_url( 'admin-post.php' ),
 *     'ajax_url'    => admin_url( 'admin-ajax.php' ),
 *     'nonce'       => wp_create_nonce( 'puppy_form_submit_123' ),
 *     'referer'     => '/contact-us/',
 *     'status'      => '',                      // '' | success | invalid | error (kết quả gửi không dùng JS)
 *     'success_message' => 'Thanks! …',         // thông báo khi gửi thành công (JS hiện lại khi gửi AJAX)
 *     'message'     => '',                      // tiêu đề lỗi (kết quả gửi không dùng JS)
 *     'errors'      => array(),                 // key => thông báo lỗi
 *     'values'      => array(),                 // key => giá trị đã nhập (hiện lại khi lỗi)
 *     'class'       => '',
 * ) );
 *
 * Class CSS: src/css/forms.css (field, field__control…) + src/css/puppy-form.css.
 * JS: src/js/components/form.js ([data-puppy-form]) gửi AJAX, hiện lỗi từng field + error box.
 *
 * @package puppy
 */

$puppy_args = wp_parse_args(
	$args ?? array(),
	array(
		'form_id'         => 0,
		'uid'             => '',
		'fields'          => array(),
		'submit_text'     => 'Send Message',
		'style'           => 'card',
		'action_url'      => '',
		'ajax_url'        => '',
		'nonce'           => '',
		'referer'         => '',
		'status'          => '',
		'success_message' => '',
		'message'         => '',
		'errors'          => array(),
		'values'          => array(),
		'class'           => '',
	)
);

if ( ! $puppy_args['fields'] || ! $puppy_args['form_id'] ) {
	return;
}

$puppy_uid     = '' !== $puppy_args['uid'] ? $puppy_args['uid'] : 'puppy-form-' . (int) $puppy_args['form_id'];
$puppy_errors  = (array) $puppy_args['errors'];
$puppy_values  = 'success' === $puppy_args['status'] ? array() : (array) $puppy_args['values'];
$puppy_classes = array_filter(
	array(
		'puppy-form',
		'plain' === $puppy_args['style'] ? 'puppy-form--plain' : 'puppy-form--card',
		$puppy_args['class'],
	)
);

/**
 * Giá trị autocomplete gợi ý theo field.
 *
 * @param array $field Field.
 */
$puppy_autocomplete = static function ( $field ) {
	if ( 'email' === $field['type'] ) {
		return 'email';
	}
	if ( 'tel' === $field['type'] ) {
		return 'tel';
	}
	if ( 'url' === $field['type'] ) {
		return 'url';
	}
	if ( 'text' === $field['type'] && preg_match( '/(^|_)name($|_)/', $field['key'] ) ) {
		return 'name';
	}
	return '';
};
?>
<form
	id="<?php echo esc_attr( $puppy_uid ); ?>"
	class="<?php echo esc_attr( implode( ' ', $puppy_classes ) ); ?>"
	action="<?php echo esc_url( $puppy_args['action_url'] ); ?>"
	method="post"
	novalidate
	data-puppy-form
	data-ajax-url="<?php echo esc_url( $puppy_args['ajax_url'] ); ?>"
	data-sending-text="<?php esc_attr_e( 'Sending…', 'puppy' ); ?>"
	data-error-title="<?php esc_attr_e( 'Quick fix needed', 'puppy' ); ?>"
	data-network-error="<?php esc_attr_e( 'Something went wrong. Please try again.', 'puppy' ); ?>"
>
	<div class="puppy-form__status" data-form-status>
		<div class="puppy-form__success" data-form-success role="status" <?php echo 'success' === $puppy_args['status'] ? '' : 'hidden'; ?>>
			<?php
			get_template_part(
				'template-parts/components/notice',
				null,
				array(
					'text'    => '<span data-form-success-text>' . esc_html( '' !== trim( (string) $puppy_args['success_message'] ) ? $puppy_args['success_message'] : __( 'Thanks! Your message has been sent.', 'puppy' ) ) . '</span>',
					'variant' => 'green',
					'border'  => 'outline',
					'rounded' => true,
				)
			);
			?>
		</div>
		<div class="form-error-box puppy-form__errors" data-form-errors tabindex="-1" <?php echo in_array( $puppy_args['status'], array( 'invalid', 'error' ), true ) ? 'role="alert"' : 'hidden'; ?>>
			<p class="form-error-box__title" data-form-errors-title><?php echo esc_html( '' !== $puppy_args['message'] && 'success' !== $puppy_args['status'] ? $puppy_args['message'] : __( 'Quick fix needed', 'puppy' ) ); ?></p>
			<ul class="form-error-box__list" data-form-errors-list>
				<?php foreach ( $puppy_args['fields'] as $puppy_field ) : ?>
					<?php if ( isset( $puppy_errors[ $puppy_field['key'] ] ) ) : ?>
						<li><a href="#<?php echo esc_attr( $puppy_uid . '-' . $puppy_field['key'] ); ?>"><?php echo esc_html( $puppy_errors[ $puppy_field['key'] ] ); ?></a></li>
					<?php endif; ?>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>

	<input type="hidden" name="action" value="puppy_form_submit">
	<input type="hidden" name="puppy_form_id" value="<?php echo esc_attr( (string) (int) $puppy_args['form_id'] ); ?>">
	<input type="hidden" name="puppy_form_nonce" value="<?php echo esc_attr( $puppy_args['nonce'] ); ?>">
	<input type="hidden" name="puppy_ts" value="<?php echo esc_attr( (string) time() ); ?>" data-form-ts>
	<input type="hidden" name="_wp_http_referer" value="<?php echo esc_attr( $puppy_args['referer'] ); ?>">

	<div class="puppy-form__hp" aria-hidden="true">
		<label for="<?php echo esc_attr( $puppy_uid ); ?>-hp"><?php esc_html_e( 'Leave this field empty', 'puppy' ); ?></label>
		<input type="text" id="<?php echo esc_attr( $puppy_uid ); ?>-hp" name="puppy_hp" value="" tabindex="-1" autocomplete="off">
	</div>

	<div class="puppy-form__fields">
		<?php
		foreach ( $puppy_args['fields'] as $puppy_field ) :
			$puppy_key      = $puppy_field['key'];
			$puppy_id       = $puppy_uid . '-' . $puppy_key;
			$puppy_name     = 'puppy_fields[' . $puppy_key . ']';
			$puppy_value    = $puppy_values[ $puppy_key ] ?? '';
			$puppy_error    = $puppy_errors[ $puppy_key ] ?? '';
			$puppy_help_id  = '' !== $puppy_field['help'] ? $puppy_id . '-help' : '';
			$puppy_error_id = $puppy_id . '-error';
			$puppy_describe = trim( $puppy_help_id . ( '' !== $puppy_error ? ' ' . $puppy_error_id : '' ) );
			$puppy_is_group = in_array( $puppy_field['type'], array( 'radio', 'checkbox' ), true ) && $puppy_field['options'];
			$puppy_is_agree = 'checkbox' === $puppy_field['type'] && ! $puppy_field['options'];
			$puppy_wrap_cls = array_filter(
				array(
					'field',
					'puppy-form__field',
					'half' === $puppy_field['width'] ? 'puppy-form__field--half' : '',
					$puppy_is_group ? 'puppy-form__group' : '',
					'' !== $puppy_error ? 'has-error' : '',
				)
			);
			$puppy_common   = sprintf(
				'%s%s%s',
				$puppy_field['required'] ? ' required aria-required="true"' : '',
				'' !== $puppy_error ? ' aria-invalid="true"' : '',
				'' !== $puppy_describe ? ' aria-describedby="' . esc_attr( $puppy_describe ) . '"' : ''
			);
			$puppy_tag      = $puppy_is_group ? 'fieldset' : 'div';
			?>
			<<?php echo esc_html( $puppy_tag ); ?> class="<?php echo esc_attr( implode( ' ', $puppy_wrap_cls ) ); ?>" data-field="<?php echo esc_attr( $puppy_key ); ?>"<?php echo $puppy_is_group && '' !== $puppy_describe ? ' aria-describedby="' . esc_attr( $puppy_describe ) . '"' : ''; ?>>
				<?php if ( $puppy_is_group ) : ?>
					<legend class="field__label"><?php echo esc_html( $puppy_field['label'] ); ?></legend>
					<div class="field__choices">
						<?php foreach ( $puppy_field['options'] as $puppy_index => $puppy_option ) : ?>
							<?php
							$puppy_checked = is_array( $puppy_value ) ? in_array( $puppy_option, $puppy_value, true ) : $puppy_option === $puppy_value;
							$puppy_opt_id  = $puppy_id . '-' . $puppy_index;
							?>
							<label class="field__choice" for="<?php echo esc_attr( $puppy_opt_id ); ?>">
								<input
									type="<?php echo esc_attr( $puppy_field['type'] ); ?>"
									id="<?php echo esc_attr( $puppy_opt_id ); ?>"
									name="<?php echo esc_attr( $puppy_name . ( 'checkbox' === $puppy_field['type'] ? '[]' : '' ) ); ?>"
									value="<?php echo esc_attr( $puppy_option ); ?>"
									<?php checked( $puppy_checked ); ?>
									<?php echo 'radio' === $puppy_field['type'] && $puppy_field['required'] ? 'required' : ''; ?>
									<?php echo '' !== $puppy_error ? 'aria-invalid="true"' : ''; ?>
								>
								<span><?php echo esc_html( $puppy_option ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				<?php elseif ( $puppy_is_agree ) : ?>
					<label class="field__choice" for="<?php echo esc_attr( $puppy_id ); ?>">
						<input type="checkbox" id="<?php echo esc_attr( $puppy_id ); ?>" name="<?php echo esc_attr( $puppy_name ); ?>" value="1" <?php checked( '' !== $puppy_value ); ?><?php echo $puppy_common; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- thuộc tính tĩnh, aria-describedby đã esc_attr. ?>>
						<span><?php echo esc_html( $puppy_field['label'] ); ?></span>
					</label>
				<?php else : ?>
					<label class="field__label" for="<?php echo esc_attr( $puppy_id ); ?>"><?php echo esc_html( $puppy_field['label'] ); ?></label>
					<?php if ( 'textarea' === $puppy_field['type'] ) : ?>
						<textarea
							class="field__control field__control--textarea"
							id="<?php echo esc_attr( $puppy_id ); ?>"
							name="<?php echo esc_attr( $puppy_name ); ?>"
							rows="5"
							maxlength="5000"
							<?php echo '' !== $puppy_field['placeholder'] ? 'placeholder="' . esc_attr( $puppy_field['placeholder'] ) . '"' : ''; ?>
							<?php echo $puppy_common; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- như trên. ?>
						><?php echo esc_textarea( (string) $puppy_value ); ?></textarea>
					<?php elseif ( 'select' === $puppy_field['type'] ) : ?>
						<div class="field__select">
							<select class="field__control" id="<?php echo esc_attr( $puppy_id ); ?>" name="<?php echo esc_attr( $puppy_name ); ?>"<?php echo $puppy_common; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- như trên. ?>>
								<option value=""><?php echo esc_html( '' !== $puppy_field['placeholder'] ? $puppy_field['placeholder'] : __( 'Select an option', 'puppy' ) ); ?></option>
								<?php foreach ( $puppy_field['options'] as $puppy_option ) : ?>
									<option value="<?php echo esc_attr( $puppy_option ); ?>" <?php selected( $puppy_option, $puppy_value ); ?>><?php echo esc_html( $puppy_option ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					<?php else : ?>
						<?php $puppy_ac = $puppy_autocomplete( $puppy_field ); ?>
						<input
							class="field__control"
							type="<?php echo esc_attr( $puppy_field['type'] ); ?>"
							id="<?php echo esc_attr( $puppy_id ); ?>"
							name="<?php echo esc_attr( $puppy_name ); ?>"
							value="<?php echo esc_attr( (string) $puppy_value ); ?>"
							maxlength="500"
							<?php echo '' !== $puppy_field['placeholder'] ? 'placeholder="' . esc_attr( $puppy_field['placeholder'] ) . '"' : ''; ?>
							<?php echo '' !== $puppy_ac ? 'autocomplete="' . esc_attr( $puppy_ac ) . '"' : ''; ?>
							<?php echo $puppy_common; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- như trên. ?>
						>
					<?php endif; ?>
				<?php endif; ?>

				<?php if ( '' !== $puppy_help_id ) : ?>
					<p class="field__help" id="<?php echo esc_attr( $puppy_help_id ); ?>"><?php echo esc_html( $puppy_field['help'] ); ?></p>
				<?php endif; ?>
				<p class="field__error" id="<?php echo esc_attr( $puppy_error_id ); ?>" data-field-error <?php echo '' === $puppy_error ? 'hidden' : ''; ?>><?php echo esc_html( $puppy_error ); ?></p>
			</<?php echo esc_html( $puppy_tag ); ?>>
		<?php endforeach; ?>
	</div>

	<div class="puppy-form__actions">
		<?php
		get_template_part(
			'template-parts/components/button',
			null,
			array(
				'text'  => '' !== trim( (string) $puppy_args['submit_text'] ) ? $puppy_args['submit_text'] : __( 'Send Message', 'puppy' ),
				'type'  => 'submit',
				'class' => 'puppy-form__submit w-full',
			)
		);
		?>
	</div>
</form>
