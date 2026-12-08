<?php
/**
 * Dữ liệu cho block puppy/page-menu (blocks/page-menu/).
 *
 * Mục = các mục cấp 1 của một menu ở Appearance → Menus (chọn trong sidebar block).
 * Mục hiện tại: mục trỏ tới đúng bài / trang / chuyên mục đang xem, hoặc URL trùng URL hiện tại.
 *
 * @package puppy
 */

/**
 * Mục của menu cho component template-parts/components/page-menu.php.
 *
 * @param int $menu_id    ID menu (term nav_menu).
 * @param int $current_id Bài / trang đang xem (0 = trang đang truy vấn).
 * @return array[] Mỗi mục { label, url, current, new_tab }.
 */
function puppy_get_page_menu_items( $menu_id, $current_id = 0 ) {
	$menu_id = absint( $menu_id );

	if ( ! $menu_id || ! is_nav_menu( $menu_id ) ) {
		return array();
	}

	$menu_items = wp_get_nav_menu_items( $menu_id, array( 'update_post_term_cache' => false ) );

	if ( ! $menu_items ) {
		return array();
	}

	$queried     = get_queried_object();
	$current_id  = $current_id ? (int) $current_id : ( $queried instanceof WP_Post ? (int) $queried->ID : 0 );
	$current_tax = $queried instanceof WP_Term ? (int) $queried->term_id : 0;
	$request     = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	$current_url = untrailingslashit( home_url( strtok( $request, '?' ) ) );
	$items       = array();

	foreach ( $menu_items as $menu_item ) {
		if ( (int) $menu_item->menu_item_parent ) {
			continue;
		}

		$object_id = (int) $menu_item->object_id;

		if ( 'post_type' === $menu_item->type ) {
			$is_current = $current_id && $object_id === $current_id;
		} elseif ( 'taxonomy' === $menu_item->type ) {
			$is_current = $current_tax && $object_id === $current_tax;
		} else {
			$is_current = '' !== $request && untrailingslashit( (string) $menu_item->url ) === $current_url;
		}

		$items[] = array(
			'label'   => wp_strip_all_tags( $menu_item->title ),
			'url'     => $menu_item->url,
			'current' => $is_current,
			'new_tab' => '_blank' === $menu_item->target,
		);
	}

	return $items;
}
