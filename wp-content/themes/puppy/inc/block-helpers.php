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
