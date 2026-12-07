<?php
/**
 * Mục lục bài viết (Table of contents, "On This Page") ở cột phải của bài đơn.
 *
 * - Appearance → Customize → Bài viết: bật/tắt mục lục, cấp heading làm điểm neo (H2 / H3 / H4),
 *   tiêu đề ({count} = số mục), đánh số, số mục tối thiểu.
 * - Từng bài: ACF `hide_toc` (inc/acf/post-fields.php) để ẩn mục lục của bài đó.
 * - Từng heading: thêm class `toc-exclude` (Advanced → Additional CSS class) để bỏ khỏi mục lục.
 *   Heading đã có HTML anchor (Advanced → HTML anchor) thì giữ id đó, chưa có thì tự sinh từ text.
 *
 * Nội dung bài được render một lần trong single.php rồi đưa qua puppy_toc_process() để gắn id
 * cho heading và lấy danh sách mục. Markup: template-parts/components/toc.php; style src/css/toc.css;
 * JS (mở/đóng trên mobile, đánh dấu mục đang đọc) src/js/components/toc.js.
 *
 * @package puppy
 */

/**
 * Giá trị mặc định của các setting mục lục.
 *
 * @return array
 */
function puppy_toc_defaults() {
	return array(
		'puppy_toc_show'     => true,
		'puppy_toc_h2'       => true,
		'puppy_toc_h3'       => false,
		'puppy_toc_h4'       => false,
		/* translators: {count} được thay bằng số mục trong mục lục. */
		'puppy_toc_title'    => __( 'On This Page ({count} Chapters)', 'puppy' ),
		'puppy_toc_numbered' => true,
		'puppy_toc_min'      => 2,
	);
}

/**
 * Đọc một setting mục lục kèm giá trị mặc định.
 *
 * @param string $key Tên setting.
 * @return mixed
 */
function puppy_toc_mod( $key ) {
	$defaults = puppy_toc_defaults();

	return get_theme_mod( $key, $defaults[ $key ] ?? null );
}

/**
 * Các cấp heading được chọn làm điểm neo, ví dụ array( 2, 3 ).
 *
 * @return int[]
 */
function puppy_toc_levels() {
	$levels = array();

	foreach ( array( 2, 3, 4 ) as $level ) {
		if ( puppy_toc_mod( 'puppy_toc_h' . $level ) ) {
			$levels[] = $level;
		}
	}

	return $levels;
}

/**
 * Mục lục có bật cho bài này không (toàn site + bài không tick `hide_toc`).
 *
 * @param int|WP_Post $post Bài viết.
 * @return bool
 */
function puppy_toc_enabled_for( $post ) {
	$post = get_post( $post );

	if ( ! $post || ! puppy_toc_mod( 'puppy_toc_show' ) || ! puppy_toc_levels() ) {
		return false;
	}

	$hidden = function_exists( 'get_field' ) ? get_field( 'hide_toc', $post->ID ) : get_post_meta( $post->ID, 'hide_toc', true );

	return ! $hidden;
}

/**
 * Gắn id cho heading (cấp được chọn) trong HTML nội dung và trả về danh sách mục lục.
 *
 * @param string $html Nội dung bài đã render.
 * @return array { html: string, items: array[] } — mỗi mục { id, text, level }.
 */
function puppy_toc_process( $html ) {
	$levels = puppy_toc_levels();

	if ( ! $levels || '' === trim( (string) $html ) ) {
		return array(
			'html'  => (string) $html,
			'items' => array(),
		);
	}

	// Id đã có trong nội dung, để id tự sinh không bị trùng.
	$used = array();
	if ( preg_match_all( '/\sid=(["\'])(.*?)\1/i', $html, $matches ) ) {
		$used = array_fill_keys( $matches[2], true );
	}

	$items   = array();
	$pattern = '/<h([' . implode( '', $levels ) . '])(\s[^>]*)?>(.*?)<\/h\1>/is';

	$html = preg_replace_callback(
		$pattern,
		static function ( $found ) use ( &$items, &$used ) {
			$level = (int) $found[1];
			$attrs = $found[2] ?? '';
			$text  = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $found[3] ), ENT_QUOTES, 'UTF-8' ) ) );

			if ( '' === $text || preg_match( '/class=(["\'])[^"\']*\btoc-exclude\b/i', $attrs ) ) {
				return $found[0];
			}

			if ( preg_match( '/\sid=(["\'])(.*?)\1/i', $attrs, $id_match ) && '' !== $id_match[2] ) {
				$id = $id_match[2];
			} else {
				$base = sanitize_title( $text );
				$base = '' !== $base ? $base : 'section';
				$id   = $base;
				for ( $i = 2; isset( $used[ $id ] ); $i++ ) {
					$id = $base . '-' . $i;
				}
				$used[ $id ] = true;
				$attrs      .= ' id="' . esc_attr( $id ) . '"';
			}

			$items[] = array(
				'id'    => $id,
				'text'  => $text,
				'level' => $level,
			);

			return '<h' . $level . $attrs . '>' . $found[3] . '</h' . $level . '>';
		},
		$html
	);

	return array(
		'html'  => $html,
		'items' => $items,
	);
}

/**
 * Tham số cho component template-parts/components/toc.php; mảng rỗng nếu không hiển thị.
 *
 * @param array $items Mục từ puppy_toc_process().
 * @return array
 */
function puppy_toc_args( $items ) {
	if ( count( $items ) < max( 1, absint( puppy_toc_mod( 'puppy_toc_min' ) ) ) ) {
		return array();
	}

	return array(
		'title'    => str_replace( '{count}', number_format_i18n( count( $items ) ), (string) puppy_toc_mod( 'puppy_toc_title' ) ),
		'items'    => $items,
		'numbered' => (bool) puppy_toc_mod( 'puppy_toc_numbered' ),
	);
}

/**
 * Customizer: thêm cài đặt mục lục vào section "Bài viết" (tạo trong inc/post-disclosure.php).
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function puppy_toc_customize_register( $wp_customize ) {
	$defaults = puppy_toc_defaults();

	$fields = array(
		'puppy_toc_show'     => array(
			'label'    => __( 'Mục lục: hiện “On This Page” ở cột phải', 'puppy' ),
			'type'     => 'checkbox',
			'sanitize' => 'puppy_sanitize_checkbox',
		),
		'puppy_toc_h2'       => array(
			'label'       => __( 'Mục lục: lấy heading H2', 'puppy' ),
			'description' => __( 'Heading được chọn làm điểm neo; bấm mục trong mục lục sẽ cuộn tới heading đó. Bỏ riêng một heading: thêm class “toc-exclude” ở Advanced → Additional CSS class.', 'puppy' ),
			'type'        => 'checkbox',
			'sanitize'    => 'puppy_sanitize_checkbox',
		),
		'puppy_toc_h3'       => array(
			'label'    => __( 'Mục lục: lấy heading H3', 'puppy' ),
			'type'     => 'checkbox',
			'sanitize' => 'puppy_sanitize_checkbox',
		),
		'puppy_toc_h4'       => array(
			'label'    => __( 'Mục lục: lấy heading H4', 'puppy' ),
			'type'     => 'checkbox',
			'sanitize' => 'puppy_sanitize_checkbox',
		),
		'puppy_toc_title'    => array(
			'label'       => __( 'Mục lục: tiêu đề', 'puppy' ),
			'description' => __( '{count} = số mục.', 'puppy' ),
			'type'        => 'text',
			'sanitize'    => 'sanitize_text_field',
		),
		'puppy_toc_numbered' => array(
			'label'       => __( 'Mục lục: đánh số 1. 2. 3.', 'puppy' ),
			'description' => __( 'Heading đã bắt đầu bằng số (vd. “1. …”) thì không đánh số thêm.', 'puppy' ),
			'type'        => 'checkbox',
			'sanitize'    => 'puppy_sanitize_checkbox',
		),
		'puppy_toc_min'      => array(
			'label'       => __( 'Mục lục: số mục tối thiểu để hiện', 'puppy' ),
			'type'        => 'number',
			'sanitize'    => 'absint',
			'input_attrs' => array(
				'min' => 1,
				'max' => 10,
			),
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
				'input_attrs' => $field['input_attrs'] ?? array(),
			)
		);
	}
}
add_action( 'customize_register', 'puppy_toc_customize_register', 20 );
