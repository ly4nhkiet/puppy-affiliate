<?php
/**
 * Hộp tác giả cuối bài viết ("About the author").
 *
 * Dữ liệu theo tác giả (Users → Profile, nhập một lần):
 * - Tên             = Display name publicly as.
 * - Dòng chức danh  = ACF `author_headline` (inc/acf/post-fields.php); trống = `author_credential`.
 * - Giới thiệu      = Biographical Info (user description, có sẵn của WordPress).
 * - Ảnh             = Profile Picture (get_avatar — Gravatar hoặc plugin avatar). Không có ảnh thì
 *                     hiện chữ tắt (avatar Gravatar mặc định "blank" trong suốt phủ lên chữ tắt).
 * Dùng chung toàn site: Customize → Bài viết (bật/tắt, text link + trang "Editorial & Review Standards").
 * Từng bài: ACF `hide_author_box`.
 *
 * Render: puppy_render_author_box() → component template-parts/components/author-box.php,
 * style src/css/author-box.css.
 *
 * @package puppy
 */

/**
 * Giá trị mặc định của các setting.
 *
 * @return array
 */
function puppy_author_box_defaults() {
	return array(
		'puppy_author_box_show'      => true,
		'puppy_author_box_link_text' => __( 'Read Our Editorial & Review Standards', 'puppy' ),
		'puppy_author_box_link_page' => 0,
	);
}

/**
 * Đọc một setting kèm giá trị mặc định.
 *
 * @param string $key Tên setting.
 * @return mixed
 */
function puppy_author_box_mod( $key ) {
	$defaults = puppy_author_box_defaults();

	return get_theme_mod( $key, $defaults[ $key ] ?? null );
}

/**
 * Tham số cho component author-box.php; mảng rỗng nếu không hiển thị.
 *
 * Hiện khi: bật toàn site → bài không tick `hide_author_box` → tác giả có giới thiệu hoặc chức danh.
 *
 * @param int|WP_Post $post Bài viết.
 * @return array
 */
function puppy_get_author_box_args( $post ) {
	$post = get_post( $post );

	if ( ! $post || ! puppy_author_box_mod( 'puppy_author_box_show' ) ) {
		return array();
	}

	$hidden = function_exists( 'get_field' ) ? get_field( 'hide_author_box', $post->ID ) : get_post_meta( $post->ID, 'hide_author_box', true );
	if ( $hidden ) {
		return array();
	}

	$author_id = (int) $post->post_author;
	$headline  = function_exists( 'get_field' ) ? get_field( 'author_headline', 'user_' . $author_id ) : get_user_meta( $author_id, 'author_headline', true );
	$headline  = trim( wp_strip_all_tags( (string) $headline ) );
	if ( '' === $headline ) {
		$headline = puppy_get_author_credential( $post );
	}

	$bio = trim( (string) get_the_author_meta( 'description', $author_id ) );

	if ( '' === $headline && '' === $bio ) {
		return array();
	}

	$name      = get_the_author_meta( 'display_name', $author_id );
	$link_page = absint( puppy_author_box_mod( 'puppy_author_box_link_page' ) );

	// Ảnh: Gravatar mặc định "blank" (trong suốt) để chữ tắt bên dưới lộ ra khi tác giả chưa có ảnh.
	$avatar = get_option( 'show_avatars' )
		? get_avatar(
			$author_id,
			112,
			'blank',
			'',
			array(
				'class'         => 'author-box__photo',
				'force_display' => false,
			)
		)
		: '';

	return array(
		'name'       => $name,
		'url'        => get_author_posts_url( $author_id ),
		'initials'   => puppy_get_initials( $name ),
		'avatar'     => (string) $avatar,
		'headline'   => $headline,
		'bio'        => $bio,
		'link_text'  => (string) puppy_author_box_mod( 'puppy_author_box_link_text' ),
		'link_url'   => $link_page && 'publish' === get_post_status( $link_page ) ? get_permalink( $link_page ) : '',
		'heading_id' => 'author-box-' . $post->ID,
	);
}

/**
 * Render hộp tác giả của bài (không in gì nếu bị tắt / thiếu dữ liệu).
 *
 * @param int|WP_Post $post Bài viết.
 */
function puppy_render_author_box( $post ) {
	$args = puppy_get_author_box_args( $post );

	if ( $args ) {
		get_template_part( 'template-parts/components/author-box', null, $args );
	}
}

/**
 * Customizer: cài đặt hộp tác giả trong section "Bài viết" (tạo ở inc/post-disclosure.php).
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function puppy_author_box_customize_register( $wp_customize ) {
	$defaults = puppy_author_box_defaults();

	$fields = array(
		'puppy_author_box_show'      => array(
			'label'       => __( 'Hộp tác giả: hiện cuối bài viết', 'puppy' ),
			'description' => __( 'Tên, ảnh (Profile Picture), giới thiệu (Biographical Info) và “Dòng chức danh đầy đủ” nhập ở Users → Profile.', 'puppy' ),
			'type'        => 'checkbox',
			'sanitize'    => 'puppy_sanitize_checkbox',
		),
		'puppy_author_box_link_text' => array(
			'label'    => __( 'Hộp tác giả: text link', 'puppy' ),
			'type'     => 'text',
			'sanitize' => 'sanitize_text_field',
		),
		'puppy_author_box_link_page' => array(
			'label'       => __( 'Hộp tác giả: trang được link tới', 'puppy' ),
			'description' => __( 'Chưa chọn = ẩn link.', 'puppy' ),
			'type'        => 'dropdown-pages',
			'sanitize'    => 'absint',
		),
	);

	foreach ( $fields as $id => $field ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $defaults[ $id ],
				'sanitize_callback' => $field['sanitize'],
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
}
add_action( 'customize_register', 'puppy_author_box_customize_register', 30 );
