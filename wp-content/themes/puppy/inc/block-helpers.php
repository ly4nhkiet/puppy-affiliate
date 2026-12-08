<?php
/**
 * Helper dùng chung cho render.php của các block.
 *
 * @package puppy
 */

/**
 * Slug màu hợp lệ: chỉ nhận slug có trong palette của theme.json.
 *
 * @param string $slug     Slug cần kiểm tra.
 * @param string $fallback Slug dùng khi không hợp lệ.
 * @return string
 */
function puppy_block_color_slug( $slug, $fallback ) {
	$palette = wp_list_pluck( (array) wp_get_global_settings( array( 'color', 'palette', 'theme' ) ), 'slug' );

	return in_array( $slug, $palette, true ) ? $slug : $fallback;
}

/**
 * Inline style cho khung section (class `block-section`): padding trên/dưới và màu nền.
 *
 * Màu nền: slug trong palette theme.json hoặc `transparent` (mặc định của mọi block Puppy —
 * attribute backgroundColor trong block.json để default "transparent").
 *
 * @param array        $attributes Block attributes (paddingTop, paddingBottom, backgroundColor).
 * @param string|false $default_bg Màu nền khi chưa chọn / slug không hợp lệ (mặc định 'transparent');
 *                                 false = block không có tùy chọn nền.
 * @return string
 */
function puppy_block_section_style( $attributes, $default_bg = 'transparent' ) {
	$style = sprintf(
		'--section-pt:%1$dpx;--section-pb:%2$dpx;',
		max( 0, (int) ( $attributes['paddingTop'] ?? 68 ) ),
		max( 0, (int) ( $attributes['paddingBottom'] ?? 68 ) )
	);

	// $default_bg = false: block không có nền (trong suốt), bỏ qua backgroundColor.
	if ( false === $default_bg ) {
		return $style;
	}

	$bg = (string) ( $attributes['backgroundColor'] ?? $default_bg );

	if ( 'transparent' !== $bg ) {
		$bg = puppy_block_color_slug( $bg, $default_bg );
	}

	if ( 'transparent' === $bg ) {
		return $style . '--section-bg:transparent;';
	}

	return $style . sprintf( '--section-bg:var(--wp--preset--color--%s);', sanitize_key( $bg ) );
}

/**
 * Biến CSS màu từ attributes lưu slug palette (màu chữ tùy chỉnh của block).
 *
 * Ví dụ: puppy_block_color_vars( $attributes, array( 'titleColor' => '--card-title-color' ) )
 * → "--card-title-color:var(--wp--preset--color--ink-primary);". Slug rỗng / không có trong palette bị bỏ qua.
 * JS tương ứng: puppyBlockEditor.colorVars().
 *
 * @param array $attributes Block attributes.
 * @param array $map        attribute => tên biến CSS.
 * @return string
 */
function puppy_block_color_vars( $attributes, $map ) {
	$style = '';

	foreach ( $map as $key => $var ) {
		$slug = puppy_block_color_slug( (string) ( $attributes[ $key ] ?? '' ), '' );

		if ( '' !== $slug ) {
			$style .= sprintf( '%s:var(--wp--preset--color--%s);', $var, sanitize_key( $slug ) );
		}
	}

	return $style;
}

/**
 * Bộ icon nét (stroke) dùng chung cho block (card-grid…): slug => [ nhãn, các path `d` trên viewBox 24×24 ].
 *
 * Nguồn duy nhất: editor nhận cùng dữ liệu qua window.puppyBlockIcons (inc/blocks.php),
 * vẽ bằng puppyBlockEditor.iconSvg(). Thêm icon: thêm một dòng ở đây.
 *
 * @return array<string, array{label: string, paths: string[]}>
 */
function puppy_block_icons() {
	return array(
		'play'     => array(
			'label' => __( 'Phát video', 'puppy' ),
			'paths' => array( 'M8 5.5v13l10-6.5z' ),
		),
		'clock'    => array(
			'label' => __( 'Đồng hồ', 'puppy' ),
			'paths' => array( 'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z', 'M12 7.5V12l3 2' ),
		),
		'chat'     => array(
			'label' => __( 'Hỏi đáp', 'puppy' ),
			'paths' => array( 'M5 5h14a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1H10l-5 4V6a1 1 0 0 1 1-1z' ),
		),
		'user'     => array(
			'label' => __( 'Người dùng', 'puppy' ),
			'paths' => array( 'M15.5 8a3.5 3.5 0 1 1-7 0 3.5 3.5 0 0 1 7 0z', 'M5 20c1-3.5 3.8-5.5 7-5.5s6 2 7 5.5' ),
		),
		'file'     => array(
			'label' => __( 'Tài liệu', 'puppy' ),
			'paths' => array( 'M7 3h7l5 5v13H7z', 'M14 3v5h5' ),
		),
		'shield'   => array(
			'label' => __( 'Khiên / an toàn', 'puppy' ),
			'paths' => array( 'M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6z' ),
		),
		'check'    => array(
			'label' => __( 'Dấu ✓', 'puppy' ),
			'paths' => array( 'M5 12.5l4.5 4.5L19 7.5' ),
		),
		'star'     => array(
			'label' => __( 'Ngôi sao', 'puppy' ),
			'paths' => array( 'M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8-5.2-2.8-5.2 2.8 1-5.8-4.3-4.1 5.9-.8z' ),
		),
		'heart'    => array(
			'label' => __( 'Trái tim', 'puppy' ),
			'paths' => array( 'M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z' ),
		),
		'home'     => array(
			'label' => __( 'Nhà', 'puppy' ),
			'paths' => array( 'M4 11l8-7 8 7v9h-5v-6H9v6H4z' ),
		),
		'calendar' => array(
			'label' => __( 'Lịch', 'puppy' ),
			'paths' => array( 'M6 5h12a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z', 'M4 10h16M9 3v4M15 3v4' ),
		),
		'video'    => array(
			'label' => __( 'Camera', 'puppy' ),
			'paths' => array( 'M4 7h11v10H4z', 'M15 10.5l5-3v9l-5-3' ),
		),
	);
}

/**
 * SVG icon trang trí (aria-hidden) theo slug của puppy_block_icons(); slug lạ = chuỗi rỗng.
 *
 * @param string $slug       Slug icon.
 * @param string $class_name Class của thẻ svg.
 * @return string
 */
function puppy_block_icon_svg( $slug, $class_name = '' ) {
	$icons = puppy_block_icons();

	if ( ! isset( $icons[ $slug ] ) ) {
		return '';
	}

	$paths = '';
	foreach ( $icons[ $slug ]['paths'] as $d ) {
		$paths .= '<path d="' . esc_attr( $d ) . '"/>';
	}

	return sprintf(
		'<svg class="%1$s" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%2$s</svg>',
		esc_attr( $class_name ),
		$paths
	);
}

/**
 * Ảnh của một mục trong block (imageId từ Media Library, không có thì imageUrl).
 *
 * @param array  $item  Mục có imageId / imageUrl / imageAlt.
 * @param string $class_name Class của thẻ img.
 * @param string $sizes Thuộc tính sizes.
 * @param string $size  Cỡ ảnh WordPress.
 * @return string HTML <img> hoặc chuỗi rỗng.
 */
function puppy_block_item_image( $item, $class_name, $sizes = '100vw', $size = 'medium_large' ) {
	$id  = absint( $item['imageId'] ?? 0 );
	$alt = trim( (string) ( $item['imageAlt'] ?? '' ) );

	if ( $id && wp_attachment_is_image( $id ) ) {
		$attrs = array(
			'class'   => $class_name,
			'sizes'   => $sizes,
			'loading' => 'lazy',
		);
		if ( '' !== $alt ) {
			$attrs['alt'] = $alt;
		}
		return wp_get_attachment_image( $id, $size, false, $attrs );
	}

	$url = trim( (string) ( $item['imageUrl'] ?? '' ) );

	if ( '' === $url ) {
		return '';
	}

	return sprintf( '<img class="%1$s" src="%2$s" alt="%3$s" loading="lazy" decoding="async" />', esc_attr( $class_name ), esc_url( $url ), esc_attr( $alt ) );
}
