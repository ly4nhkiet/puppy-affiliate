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
 * @param array  $attributes Block attributes (paddingTop, paddingBottom, backgroundColor).
 * @param string $default_bg Slug màu nền mặc định.
 * @return string
 */
function puppy_block_section_style( $attributes, $default_bg = 'paper-white' ) {
	$bg = puppy_block_color_slug( $attributes['backgroundColor'] ?? $default_bg, $default_bg );

	return sprintf(
		'--section-pt:%1$dpx;--section-pb:%2$dpx;--section-bg:var(--wp--preset--color--%3$s);',
		max( 0, (int) ( $attributes['paddingTop'] ?? 68 ) ),
		max( 0, (int) ( $attributes['paddingBottom'] ?? 68 ) ),
		sanitize_key( $bg )
	);
}
