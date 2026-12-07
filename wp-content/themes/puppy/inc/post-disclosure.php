<?php
/**
 * Ghi chú affiliate trong bài viết ("Reader-Supported Guide: …") — nội dung dùng chung toàn site.
 *
 * - Appearance → Customize → Bài viết: bật/tắt, nhãn đậm, nội dung, text link + trang được link,
 *   các post type hiển thị.
 * - Từng bài: ACF field `hide_disclosure` (True / False, đăng ký trong code ở inc/acf/post-fields.php)
 *   để ẩn riêng bài đó.
 * Render: puppy_render_post_disclosure() → component template-parts/components/notice.php
 * (class `post-disclosure`, style trong src/css/notices.css).
 *
 * @package puppy
 */

/**
 * Giá trị mặc định của các setting.
 *
 * @return array
 */
function puppy_disclosure_defaults() {
	return array(
		'puppy_disclosure_show'      => true,
		'puppy_disclosure_label'     => __( 'Reader-Supported Guide:', 'puppy' ),
		'puppy_disclosure_text'      => __( 'Our schedules and guides are free. When you enroll in a third-party training program through our links, we may earn an affiliate commission at no extra cost to you.', 'puppy' ),
		'puppy_disclosure_link_text' => __( 'Learn how we review', 'puppy' ),
		'puppy_disclosure_link_page' => 0,
	);
}

/**
 * Đọc một setting kèm giá trị mặc định.
 *
 * @param string $key Tên setting.
 * @return mixed
 */
function puppy_disclosure_mod( $key ) {
	$defaults = puppy_disclosure_defaults();

	return get_theme_mod( $key, $defaults[ $key ] ?? null );
}

/**
 * Post type có thể bật ghi chú (public, trừ attachment).
 *
 * @return array slug => tên hiển thị.
 */
function puppy_disclosure_available_post_types() {
	$types = array();

	foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
		if ( 'attachment' === $type->name ) {
			continue;
		}
		$types[ $type->name ] = $type->labels->name;
	}

	return $types;
}

/**
 * Setting bật ghi chú cho một post type. Mặc định chỉ bật cho `post`.
 *
 * @param string $post_type Post type.
 * @return string
 */
function puppy_disclosure_post_type_setting( $post_type ) {
	return 'puppy_disclosure_pt_' . $post_type;
}

/**
 * Ghi chú có hiển thị trên bài này không.
 *
 * Bật toàn site → post type được chọn → bài không tick `hide_disclosure`.
 *
 * @param int|WP_Post $post Bài viết.
 * @return bool
 */
function puppy_disclosure_enabled_for( $post ) {
	$post = get_post( $post );

	if ( ! $post || ! puppy_disclosure_mod( 'puppy_disclosure_show' ) ) {
		return false;
	}

	if ( ! get_theme_mod( puppy_disclosure_post_type_setting( $post->post_type ), 'post' === $post->post_type ) ) {
		return false;
	}

	$hidden = function_exists( 'get_field' ) ? get_field( 'hide_disclosure', $post->ID ) : get_post_meta( $post->ID, 'hide_disclosure', true );

	return ! $hidden;
}

/**
 * HTML cho phép trong nội dung ghi chú (đậm, nghiêng, link).
 *
 * @param string $value Giá trị.
 * @return string
 */
function puppy_sanitize_disclosure_html( $value ) {
	return wp_kses(
		(string) $value,
		array(
			'strong' => array(),
			'em'     => array(),
			'a'      => array(
				'href'   => true,
				'target' => true,
				'rel'    => true,
			),
		)
	);
}

/**
 * Render ghi chú cho bài hiện tại (hoặc bài truyền vào). Không in gì nếu bị tắt.
 *
 * @param int|WP_Post|null $post Bài viết; null = bài đang xem.
 */
function puppy_render_post_disclosure( $post = null ) {
	$post = get_post( $post ? $post : get_queried_object_id() );

	if ( ! $post || ! puppy_disclosure_enabled_for( $post ) ) {
		return;
	}

	$text      = trim( (string) puppy_disclosure_mod( 'puppy_disclosure_text' ) );
	$link_text = trim( (string) puppy_disclosure_mod( 'puppy_disclosure_link_text' ) );
	$link_page = absint( puppy_disclosure_mod( 'puppy_disclosure_link_page' ) );
	$link_url  = $link_page && 'publish' === get_post_status( $link_page ) ? get_permalink( $link_page ) : '';

	if ( '' !== $link_text && $link_url ) {
		$text .= ' <a href="' . esc_url( $link_url ) . '">' . esc_html( $link_text ) . '</a>.';
	}

	get_template_part(
		'template-parts/components/notice',
		null,
		array(
			'label'   => esc_html( puppy_disclosure_mod( 'puppy_disclosure_label' ) ),
			'text'    => $text,
			'variant' => 'stone',
			'border'  => 'plain',
			'class'   => 'post-disclosure',
		)
	);
}

/**
 * Customizer: section "Bài viết".
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function puppy_disclosure_customize_register( $wp_customize ) {
	$defaults = puppy_disclosure_defaults();

	$wp_customize->add_section(
		'puppy_article',
		array(
			'title'       => __( 'Bài viết', 'puppy' ),
			'description' => __( 'Ghi chú affiliate hiện dưới thông tin tác giả của mọi bài thuộc post type được chọn. Ẩn riêng một bài: tick “Ẩn ghi chú affiliate” khi sửa bài.', 'puppy' ),
			'priority'    => 35,
		)
	);

	$fields = array(
		'puppy_disclosure_show'      => array(
			'label'    => __( 'Hiện ghi chú affiliate', 'puppy' ),
			'type'     => 'checkbox',
			'sanitize' => 'puppy_sanitize_checkbox',
		),
		'puppy_disclosure_label'     => array(
			'label'    => __( 'Nhãn (in đậm)', 'puppy' ),
			'type'     => 'text',
			'sanitize' => 'sanitize_text_field',
		),
		'puppy_disclosure_text'      => array(
			'label'       => __( 'Nội dung', 'puppy' ),
			'description' => __( 'Cho phép <strong>, <em>, <a href="…">.', 'puppy' ),
			'type'        => 'textarea',
			'sanitize'    => 'puppy_sanitize_disclosure_html',
		),
		'puppy_disclosure_link_text' => array(
			'label'       => __( 'Text link cuối', 'puppy' ),
			'description' => __( 'Hiện khi đã chọn trang bên dưới.', 'puppy' ),
			'type'        => 'text',
			'sanitize'    => 'sanitize_text_field',
		),
		'puppy_disclosure_link_page' => array(
			'label'    => __( 'Trang được link tới', 'puppy' ),
			'type'     => 'dropdown-pages',
			'sanitize' => 'absint',
		),
	);

	foreach ( puppy_disclosure_available_post_types() as $post_type => $label ) {
		$fields[ puppy_disclosure_post_type_setting( $post_type ) ] = array(
			/* translators: %s: tên post type, ví dụ "Posts". */
			'label'    => sprintf( __( 'Hiện trên: %s', 'puppy' ), $label ),
			'type'     => 'checkbox',
			'sanitize' => 'puppy_sanitize_checkbox',
			'default'  => 'post' === $post_type,
		);
	}

	foreach ( $fields as $id => $field ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => array_key_exists( 'default', $field ) ? $field['default'] : $defaults[ $id ],
				'sanitize_callback' => $field['sanitize'],
				'transport'         => 'postMessage',
			)
		);

		$wp_customize->add_control(
			$id,
			array(
				'label'       => $field['label'],
				'description' => $field['description'] ?? '',
				'section'     => 'puppy_article',
				'type'        => $field['type'],
			)
		);
	}

	if ( isset( $wp_customize->selective_refresh ) ) {
		$wp_customize->selective_refresh->add_partial(
			'puppy_post_disclosure',
			array(
				'selector'            => '.js-post-disclosure',
				'settings'            => array_keys( $fields ),
				'render_callback'     => static function () {
					puppy_render_post_disclosure();
				},
				'container_inclusive' => false,
				'fallback_refresh'    => true,
			)
		);
	}
}
add_action( 'customize_register', 'puppy_disclosure_customize_register' );
