<?php
/**
 * Cuối bài viết: "Continue Reading in …" (bài liên quan) và CTA (Synced Pattern).
 *
 * Bài liên quan (puppy_render_related_posts()):
 * - Tự động: bài mới nhất cùng chuyên mục chính (puppy_get_post_primary_category()), bỏ bài đang xem;
 *   thiếu thì lấy thêm từ chuyên mục cha. Chọn tay ở từng bài bằng ACF `related_posts` (Relationship).
 * - Customize → Bài viết: bật/tắt, số bài, tiêu đề ({category}), tiêu đề khi bài không có chuyên mục,
 *   mô tả, text link ({count} = số bài của chuyên mục) — link về trang chuyên mục.
 * - Thẻ bài render bằng block puppy/post-list kiểu lưới (render_block) để dùng chung giao diện.
 * - Từng bài ẩn bằng ACF `hide_related`.
 *
 * CTA (puppy_render_post_cta()):
 * - Nội dung là Synced Pattern (Appearance → Patterns) — soạn bằng block editor.
 * - Customize → Bài viết: bật/tắt + chọn pattern mặc định; từng bài đổi pattern bằng ACF `cta_pattern`,
 *   ẩn bằng `hide_cta`.
 *
 * Template: template-parts/post/related.php; style src/css/post-related.css.
 *
 * @package puppy
 */

/**
 * Giá trị mặc định của các setting.
 *
 * @return array
 */
function puppy_related_defaults() {
	return array(
		'puppy_related_show'           => true,
		'puppy_related_count'          => 3,
		/* translators: {category} = tên chuyên mục. */
		'puppy_related_title'          => __( 'Continue Reading in {category}', 'puppy' ),
		'puppy_related_title_fallback' => __( 'Continue Reading', 'puppy' ),
		'puppy_related_description'    => '',
		/* translators: {count} = số bài trong chuyên mục. */
		'puppy_related_link'           => __( 'Browse All {count} Guides', 'puppy' ),
		'puppy_cta_show'               => true,
		'puppy_cta_pattern'            => 0,
	);
}

/**
 * Đọc một setting kèm giá trị mặc định.
 *
 * @param string $key Tên setting.
 * @return mixed
 */
function puppy_related_mod( $key ) {
	$defaults = puppy_related_defaults();

	return get_theme_mod( $key, $defaults[ $key ] ?? null );
}

/**
 * Đọc field ACF của bài (fallback post meta).
 *
 * @param string $name    Field name.
 * @param int    $post_id ID bài.
 * @return mixed
 */
function puppy_related_field( $name, $post_id ) {
	return function_exists( 'get_field' ) ? get_field( $name, $post_id ) : get_post_meta( $post_id, $name, true );
}

/**
 * ID bài liên quan: chọn tay (ACF `related_posts`) hoặc tự động theo chuyên mục.
 *
 * @param WP_Post $post  Bài đang xem.
 * @param int     $count Số bài.
 * @return int[]
 */
function puppy_get_related_post_ids( $post, $count ) {
	$manual = array_filter( array_map( 'absint', (array) puppy_related_field( 'related_posts', $post->ID ) ) );
	$manual = array_values(
		array_filter(
			$manual,
			static function ( $id ) use ( $post ) {
				return $id !== (int) $post->ID && 'publish' === get_post_status( $id );
			}
		)
	);

	if ( $manual ) {
		return array_slice( $manual, 0, $count );
	}

	$primary = puppy_get_post_primary_category( $post );
	if ( ! $primary ) {
		return array();
	}

	// Chuyên mục chính trước, thiếu thì lấy thêm từ các chuyên mục cha.
	$ids = array();
	foreach ( array_merge( array( $primary->term_id ), get_ancestors( $primary->term_id, 'category', 'taxonomy' ) ) as $term_id ) {
		$found = get_posts(
			array(
				'post_type'        => 'post',
				'post_status'      => 'publish',
				'cat'              => $term_id,
				'posts_per_page'   => $count - count( $ids ),
				'post__not_in'     => array_merge( array( $post->ID ), $ids ),
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => false,
			)
		);
		$ids   = array_merge( $ids, array_map( 'absint', $found ) );

		if ( count( $ids ) >= $count ) {
			break;
		}
	}

	return $ids;
}

/**
 * Tham số cho template-parts/post/related.php; mảng rỗng nếu không hiển thị.
 *
 * @param int|WP_Post $post Bài viết.
 * @return array
 */
function puppy_get_related_args( $post ) {
	$post = get_post( $post );

	if ( ! $post || ! puppy_related_mod( 'puppy_related_show' ) || puppy_related_field( 'hide_related', $post->ID ) ) {
		return array();
	}

	$count = max( 1, min( 6, absint( puppy_related_mod( 'puppy_related_count' ) ) ) );
	$ids   = puppy_get_related_post_ids( $post, $count );

	if ( ! $ids ) {
		return array();
	}

	$primary = puppy_get_post_primary_category( $post );
	$title   = $primary
		? str_replace( '{category}', $primary->name, (string) puppy_related_mod( 'puppy_related_title' ) )
		: (string) puppy_related_mod( 'puppy_related_title_fallback' );

	$link_text = '';
	$link_url  = '';
	if ( $primary ) {
		$link_text = str_replace( '{count}', number_format_i18n( (int) $primary->count ), (string) puppy_related_mod( 'puppy_related_link' ) );
		$link_url  = get_category_link( $primary );
	}

	return array(
		'post_id'     => $post->ID,
		'title'       => $title,
		'description' => (string) puppy_related_mod( 'puppy_related_description' ),
		'link_text'   => $link_text,
		'link_url'    => is_wp_error( $link_url ) ? '' : $link_url,
		'post_ids'    => $ids,
	);
}

/**
 * Render section bài liên quan.
 *
 * @param int|WP_Post $post Bài viết.
 */
function puppy_render_related_posts( $post ) {
	$args = puppy_get_related_args( $post );

	if ( $args ) {
		get_template_part( 'template-parts/post/related', null, $args );
	}
}

/**
 * Synced Pattern (wp_block) đã xuất bản có thể chọn làm CTA.
 *
 * @return array ID => tiêu đề.
 */
function puppy_cta_pattern_choices() {
	$choices  = array( 0 => __( '— Chưa chọn —', 'puppy' ) );
	$patterns = get_posts(
		array(
			'post_type'      => 'wp_block',
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);

	foreach ( $patterns as $pattern ) {
		// Pattern không đồng bộ (unsynced) chỉ là mẫu chèn, không dùng làm CTA dùng chung.
		if ( 'unsynced' === get_post_meta( $pattern->ID, 'wp_pattern_sync_status', true ) ) {
			continue;
		}
		$choices[ $pattern->ID ] = $pattern->post_title ? $pattern->post_title : '#' . $pattern->ID;
	}

	return $choices;
}

/**
 * Render CTA cuối bài (Synced Pattern). Không in gì nếu tắt / chưa chọn pattern.
 *
 * @param int|WP_Post $post Bài viết.
 */
function puppy_render_post_cta( $post ) {
	$post = get_post( $post );

	if ( ! $post || ! puppy_related_mod( 'puppy_cta_show' ) || puppy_related_field( 'hide_cta', $post->ID ) ) {
		return;
	}

	$pattern_id = absint( puppy_related_field( 'cta_pattern', $post->ID ) );
	if ( ! $pattern_id ) {
		$pattern_id = absint( puppy_related_mod( 'puppy_cta_pattern' ) );
	}

	puppy_render_cta_pattern( $pattern_id );
}

/**
 * Render một Synced Pattern làm section CTA (cuối bài, trang chuyên mục).
 *
 * @param int $pattern_id ID wp_block.
 */
function puppy_render_cta_pattern( $pattern_id ) {
	$pattern_id = absint( $pattern_id );

	if ( ! $pattern_id || 'wp_block' !== get_post_type( $pattern_id ) || 'publish' !== get_post_status( $pattern_id ) ) {
		return;
	}

	// core/block tự chống lặp vô hạn và áp dụng các override của pattern.
	$html = do_blocks( sprintf( '<!-- wp:block {"ref":%d} /-->', $pattern_id ) );

	if ( '' === trim( $html ) ) {
		return;
	}
	?>
	<div class="post-cta">
		<div class="site-container">
			<?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML của block do WordPress render. ?>
		</div>
	</div>
	<?php
}

/**
 * Sanitize ID pattern CTA.
 *
 * @param mixed $value Giá trị.
 * @return int
 */
function puppy_sanitize_cta_pattern( $value ) {
	$value = absint( $value );

	return $value && 'wp_block' === get_post_type( $value ) ? $value : 0;
}

/**
 * Customizer: cài đặt bài liên quan + CTA trong section "Bài viết".
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function puppy_related_customize_register( $wp_customize ) {
	$defaults = puppy_related_defaults();

	$fields = array(
		'puppy_related_show'           => array(
			'label'    => __( 'Bài liên quan: hiện “Continue Reading…” cuối bài', 'puppy' ),
			'type'     => 'checkbox',
			'sanitize' => 'puppy_sanitize_checkbox',
		),
		'puppy_related_count'          => array(
			'label'       => __( 'Bài liên quan: số bài', 'puppy' ),
			'type'        => 'number',
			'sanitize'    => 'absint',
			'input_attrs' => array(
				'min' => 1,
				'max' => 6,
			),
		),
		'puppy_related_title'          => array(
			'label'       => __( 'Bài liên quan: tiêu đề', 'puppy' ),
			'description' => __( '{category} = chuyên mục chính của bài.', 'puppy' ),
			'type'        => 'text',
			'sanitize'    => 'sanitize_text_field',
		),
		'puppy_related_title_fallback' => array(
			'label'    => __( 'Bài liên quan: tiêu đề khi bài chưa có chuyên mục', 'puppy' ),
			'type'     => 'text',
			'sanitize' => 'sanitize_text_field',
		),
		'puppy_related_description'    => array(
			'label'    => __( 'Bài liên quan: mô tả', 'puppy' ),
			'type'     => 'textarea',
			'sanitize' => 'sanitize_textarea_field',
		),
		'puppy_related_link'           => array(
			'label'       => __( 'Bài liên quan: text link về chuyên mục', 'puppy' ),
			'description' => __( '{count} = số bài trong chuyên mục. Để trống = ẩn link.', 'puppy' ),
			'type'        => 'text',
			'sanitize'    => 'sanitize_text_field',
		),
		'puppy_cta_show'               => array(
			'label'    => __( 'CTA cuối bài: hiện', 'puppy' ),
			'type'     => 'checkbox',
			'sanitize' => 'puppy_sanitize_checkbox',
		),
		'puppy_cta_pattern'            => array(
			'label'       => __( 'CTA cuối bài: Synced Pattern', 'puppy' ),
			'description' => __( 'Tạo / sửa ở Appearance → Patterns (bật Synced). Từng bài có thể chọn pattern khác hoặc ẩn trong khung “Tùy chọn bài viết”.', 'puppy' ),
			'type'        => 'select',
			'sanitize'    => 'puppy_sanitize_cta_pattern',
			'choices'     => puppy_cta_pattern_choices(),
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
				'choices'     => $field['choices'] ?? array(),
				'input_attrs' => $field['input_attrs'] ?? array(),
			)
		);
	}
}
add_action( 'customize_register', 'puppy_related_customize_register', 40 );
