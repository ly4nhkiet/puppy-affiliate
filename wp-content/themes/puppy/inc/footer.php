<?php
/**
 * Footer của site — nội dung quản lý trong CMS.
 *
 * - Appearance → Menus: 3 vị trí `footer-1`, `footer-2`, `footer-3` (một cột link mỗi vị trí,
 *   tiêu đề cột = tên menu, 1 cấp). Vị trí chưa gán menu thì cột ẩn.
 * - Appearance → Customize → Footer: Affiliate Disclosure (bật/tắt + nội dung), logo nền tối,
 *   đoạn mô tả (trống = Tagline), copyright (hỗ trợ {year}, {site}), text góc phải dưới.
 * Bố cục, màu (nền ink-primary) cố định trong code: template-parts/footer/site-footer.php,
 * src/css/footer.css.
 *
 * @package puppy
 */

/**
 * Vị trí menu của footer (location => tên hiển thị trong Appearance → Menus).
 *
 * @return array
 */
function puppy_footer_menu_locations() {
	return array(
		'footer-1' => __( 'Footer column 1', 'puppy' ),
		'footer-2' => __( 'Footer column 2', 'puppy' ),
		'footer-3' => __( 'Footer column 3', 'puppy' ),
	);
}

/**
 * Đăng ký vị trí menu footer.
 */
function puppy_register_footer_menus() {
	register_nav_menus( puppy_footer_menu_locations() );
}
add_action( 'after_setup_theme', 'puppy_register_footer_menus' );

/**
 * Giá trị mặc định của các setting footer.
 *
 * @return array
 */
function puppy_footer_defaults() {
	return array(
		'puppy_footer_disclosure_show' => true,
		'puppy_footer_disclosure'      => __( '<strong>Affiliate Disclosure:</strong> {site} is an independent, reader-supported resource. We may earn an affiliate commission when you enroll in third-party dog training courses through links on our site, at no additional cost to you.', 'puppy' ),
		'puppy_footer_logo'            => 0,
		'puppy_footer_description'     => '',
		'puppy_footer_copyright'       => __( '© {year} {site}. All rights reserved.', 'puppy' ),
		'puppy_footer_bottom_right'    => '',
	);
}

/**
 * Đọc một setting footer kèm giá trị mặc định.
 *
 * @param string $key Tên setting.
 * @return mixed
 */
function puppy_footer_mod( $key ) {
	$defaults = puppy_footer_defaults();

	return get_theme_mod( $key, $defaults[ $key ] ?? null );
}

/**
 * Thay {year}, {site} trong text footer.
 *
 * @param string $text Text.
 * @return string
 */
function puppy_footer_placeholders( $text ) {
	return strtr(
		(string) $text,
		array(
			'{year}' => wp_date( 'Y' ),
			'{site}' => get_bloginfo( 'name', 'display' ),
		)
	);
}

/**
 * HTML cho phép trong Affiliate Disclosure (đậm, nghiêng, link).
 *
 * @return array
 */
function puppy_footer_allowed_html() {
	return array(
		'strong' => array(),
		'b'      => array(),
		'em'     => array(),
		'i'      => array(),
		'br'     => array(),
		'a'      => array(
			'href'   => true,
			'target' => true,
			'rel'    => true,
		),
	);
}

/**
 * Sanitize Affiliate Disclosure.
 *
 * @param string $value Giá trị.
 * @return string
 */
function puppy_sanitize_footer_html( $value ) {
	return wp_kses( (string) $value, puppy_footer_allowed_html() );
}

/**
 * Dữ liệu một cột menu footer, hoặc null nếu vị trí chưa gán menu / menu rỗng.
 *
 * @param string $location Vị trí menu.
 * @return array|null { title: string, html: string }
 */
function puppy_footer_menu_column( $location ) {
	$locations = get_nav_menu_locations();

	if ( empty( $locations[ $location ] ) ) {
		return null;
	}

	$menu = wp_get_nav_menu_object( $locations[ $location ] );

	if ( ! $menu ) {
		return null;
	}

	$html = wp_nav_menu(
		array(
			'theme_location' => $location,
			'container'      => false,
			'menu_class'     => 'site-footer__links',
			'depth'          => 1,
			'fallback_cb'    => false,
			'echo'           => false,
		)
	);

	if ( ! $html ) {
		return null;
	}

	return array(
		'title' => $menu->name,
		'html'  => $html,
	);
}

/**
 * Render phần trong của footer (footer.php + selective refresh của Customizer).
 */
function puppy_render_footer() {
	$columns = array();
	foreach ( array_keys( puppy_footer_menu_locations() ) as $location ) {
		$column = puppy_footer_menu_column( $location );
		if ( $column ) {
			$columns[ $location ] = $column;
		}
	}

	$description = trim( (string) puppy_footer_mod( 'puppy_footer_description' ) );
	if ( '' === $description ) {
		$description = get_bloginfo( 'description', 'display' );
	}

	get_template_part(
		'template-parts/footer/site-footer',
		null,
		array(
			'disclosure'   => puppy_footer_mod( 'puppy_footer_disclosure_show' ) ? puppy_footer_placeholders( puppy_footer_mod( 'puppy_footer_disclosure' ) ) : '',
			'logo_id'      => absint( puppy_footer_mod( 'puppy_footer_logo' ) ),
			'description'  => $description,
			'columns'      => $columns,
			'copyright'    => puppy_footer_placeholders( puppy_footer_mod( 'puppy_footer_copyright' ) ),
			'bottom_right' => puppy_footer_placeholders( puppy_footer_mod( 'puppy_footer_bottom_right' ) ),
		)
	);
}

/**
 * Customizer: section "Footer".
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function puppy_footer_customize_register( $wp_customize ) {
	$defaults = puppy_footer_defaults();

	$wp_customize->add_section(
		'puppy_footer',
		array(
			'title'       => __( 'Footer', 'puppy' ),
			'description' => __( 'Cột link: Appearance → Menus, gán menu vào “Footer column 1/2/3” (tiêu đề cột = tên menu). {year} = năm hiện tại, {site} = tên site.', 'puppy' ),
			'priority'    => 36,
		)
	);

	$fields = array(
		'puppy_footer_disclosure_show' => array(
			'label'    => __( 'Hiện Affiliate Disclosure', 'puppy' ),
			'type'     => 'checkbox',
			'sanitize' => 'puppy_sanitize_checkbox',
		),
		'puppy_footer_disclosure'      => array(
			'label'       => __( 'Affiliate Disclosure', 'puppy' ),
			'description' => __( 'Cho phép <strong>, <em>, <a href="…">. Nên có link tới trang Affiliate Disclosure.', 'puppy' ),
			'type'        => 'textarea',
			'sanitize'    => 'puppy_sanitize_footer_html',
		),
		'puppy_footer_description'     => array(
			'label'       => __( 'Mô tả dưới logo', 'puppy' ),
			'description' => __( 'Để trống = dùng Tagline (Site Identity).', 'puppy' ),
			'type'        => 'textarea',
			'sanitize'    => 'sanitize_textarea_field',
		),
		'puppy_footer_copyright'       => array(
			'label'    => __( 'Copyright (trái dưới)', 'puppy' ),
			'type'     => 'text',
			'sanitize' => 'sanitize_text_field',
		),
		'puppy_footer_bottom_right'    => array(
			'label'       => __( 'Text góc phải dưới', 'puppy' ),
			'description' => __( 'Để trống = ẩn.', 'puppy' ),
			'type'        => 'text',
			'sanitize'    => 'sanitize_text_field',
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
				'label'       => $field['label'],
				'description' => $field['description'] ?? '',
				'section'     => 'puppy_footer',
				'type'        => $field['type'],
			)
		);
	}

	$wp_customize->add_setting(
		'puppy_footer_logo',
		array(
			'default'           => 0,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);

	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'puppy_footer_logo',
			array(
				'label'       => __( 'Logo footer (nền tối)', 'puppy' ),
				'description' => __( 'Logo màu sáng cho nền footer tối. Để trống = logo sáng mặc định của theme.', 'puppy' ),
				'section'     => 'puppy_footer',
				'mime_type'   => 'image',
				'priority'    => 15,
			)
		)
	);

	if ( isset( $wp_customize->selective_refresh ) ) {
		$wp_customize->selective_refresh->add_partial(
			'puppy_footer',
			array(
				'selector'            => '.js-site-footer',
				'settings'            => array_merge( array_keys( $fields ), array( 'puppy_footer_logo' ) ),
				'render_callback'     => 'puppy_render_footer',
				'container_inclusive' => false,
				'fallback_refresh'    => true,
			)
		);
	}
}
add_action( 'customize_register', 'puppy_footer_customize_register' );
