<?php
/**
 * Nút CTA bên phải header, chỉnh trong Appearance → Customize → Header button.
 *
 * Cho phép: ẩn/hiện, đổi text, link, mở tab mới, loại button (primary / secondary).
 *
 * @package puppy
 */

/**
 * Giá trị mặc định của các setting.
 *
 * @return array
 */
function puppy_header_cta_defaults() {
	return array(
		'puppy_header_cta_show'    => true,
		'puppy_header_cta_text'    => __( 'Explore Courses', 'puppy' ),
		'puppy_header_cta_url'     => '#',
		'puppy_header_cta_new_tab' => false,
		'puppy_header_cta_variant' => 'primary',
	);
}

/**
 * Các loại button cho phép chọn.
 *
 * @return array
 */
function puppy_header_cta_variants() {
	return array(
		'primary'   => __( 'Primary (nền xanh)', 'puppy' ),
		'secondary' => __( 'Secondary (viền)', 'puppy' ),
	);
}

/**
 * Đọc một setting kèm giá trị mặc định.
 *
 * @param string $key Tên setting.
 * @return mixed
 */
function puppy_header_cta_mod( $key ) {
	$defaults = puppy_header_cta_defaults();

	return get_theme_mod( $key, $defaults[ $key ] ?? null );
}

/**
 * Render nút CTA (dùng trong header.php và selective refresh của Customizer).
 */
function puppy_render_header_cta() {
	if ( ! puppy_header_cta_mod( 'puppy_header_cta_show' ) ) {
		return;
	}

	get_template_part(
		'template-parts/components/button',
		null,
		array(
			'text'    => puppy_header_cta_mod( 'puppy_header_cta_text' ),
			'url'     => puppy_header_cta_mod( 'puppy_header_cta_url' ),
			'variant' => puppy_header_cta_mod( 'puppy_header_cta_variant' ),
			'size'    => 'sm',
			'new_tab' => (bool) puppy_header_cta_mod( 'puppy_header_cta_new_tab' ),
		)
	);
}

/**
 * Sanitize checkbox.
 *
 * @param mixed $value Giá trị.
 * @return bool
 */
function puppy_sanitize_checkbox( $value ) {
	return (bool) $value;
}

/**
 * Sanitize loại button.
 *
 * @param string $value Giá trị.
 * @return string
 */
function puppy_sanitize_header_cta_variant( $value ) {
	return array_key_exists( $value, puppy_header_cta_variants() ) ? $value : 'primary';
}

/**
 * Đăng ký section và control trong Customizer.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function puppy_header_cta_customize_register( $wp_customize ) {
	$defaults = puppy_header_cta_defaults();

	$wp_customize->add_section(
		'puppy_header_cta',
		array(
			'title'       => __( 'Header button', 'puppy' ),
			'description' => __( 'Nút bên phải menu ở header.', 'puppy' ),
			'priority'    => 35,
		)
	);

	$fields = array(
		'puppy_header_cta_show'    => array(
			'label'    => __( 'Hiện button', 'puppy' ),
			'type'     => 'checkbox',
			'sanitize' => 'puppy_sanitize_checkbox',
		),
		'puppy_header_cta_text'    => array(
			'label'    => __( 'Text', 'puppy' ),
			'type'     => 'text',
			'sanitize' => 'sanitize_text_field',
		),
		'puppy_header_cta_url'     => array(
			'label'    => __( 'Link', 'puppy' ),
			'type'     => 'url',
			'sanitize' => 'esc_url_raw',
		),
		'puppy_header_cta_new_tab' => array(
			'label'    => __( 'Mở link trong tab mới', 'puppy' ),
			'type'     => 'checkbox',
			'sanitize' => 'puppy_sanitize_checkbox',
		),
		'puppy_header_cta_variant' => array(
			'label'    => __( 'Loại button', 'puppy' ),
			'type'     => 'select',
			'sanitize' => 'puppy_sanitize_header_cta_variant',
			'choices'  => puppy_header_cta_variants(),
		),
	);

	foreach ( $fields as $id => $field ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $defaults[ $id ],
				'sanitize_callback' => $field['sanitize'],
				'transport'         => 'postMessage',
			)
		);

		$wp_customize->add_control(
			$id,
			array(
				'label'   => $field['label'],
				'section' => 'puppy_header_cta',
				'type'    => $field['type'],
				'choices' => $field['choices'] ?? array(),
			)
		);
	}

	if ( isset( $wp_customize->selective_refresh ) ) {
		$wp_customize->selective_refresh->add_partial(
			'puppy_header_cta',
			array(
				'selector'            => '.js-header-cta',
				'settings'            => array_keys( $fields ),
				'render_callback'     => 'puppy_render_header_cta',
				'container_inclusive' => false,
				'fallback_refresh'    => true,
			)
		);
	}
}
add_action( 'customize_register', 'puppy_header_cta_customize_register' );
