<?php
/**
 * Menu chính (menu-1) trong header: nhãn, mũi tên dropdown, mô tả mục con.
 *
 * - Mục cấp 1: nhãn bọc trong `.site-nav__label` (gạch chân khi hover / mở),
 *   mục có menu con thêm icon chevron `.site-nav__chevron` (trang trí).
 * - Mục cấp 2: thêm dòng mô tả `.site-nav__desc` lấy từ ô "Description" của
 *   mục menu (Appearance → Menus → Screen Options → bật "Description").
 *
 * Style: src/css/header.css.
 *
 * @package puppy
 */

/**
 * Bọc tiêu đề mục menu header bằng markup cho dropdown.
 *
 * @param string   $title     Tiêu đề mục menu (đã lọc).
 * @param WP_Post  $menu_item Mục menu.
 * @param stdClass $args      Tham số wp_nav_menu().
 * @param int      $depth     Cấp của mục (0 = cấp 1).
 * @return string
 */
function puppy_header_nav_item_title( $title, $menu_item, $args, $depth ) {
	if ( ! isset( $args->theme_location ) || 'menu-1' !== $args->theme_location ) {
		return $title;
	}

	$html = '<span class="site-nav__label">' . $title . '</span>';

	if ( 0 === (int) $depth ) {
		if ( in_array( 'menu-item-has-children', (array) $menu_item->classes, true ) ) {
			$html .= '<svg class="site-nav__chevron" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 6l4 4 4-4" /></svg>';
		}
		return $html;
	}

	$description = isset( $menu_item->description ) ? trim( $menu_item->description ) : '';
	if ( '' !== $description ) {
		$html .= '<span class="site-nav__desc">' . esc_html( $description ) . '</span>';
	}

	return $html;
}
add_filter( 'nav_menu_item_title', 'puppy_header_nav_item_title', 10, 4 );
