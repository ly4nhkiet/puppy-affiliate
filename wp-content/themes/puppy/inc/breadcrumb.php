<?php
/**
 * Breadcrumb cho block puppy/breadcrumb (blocks/breadcrumb/).
 *
 * Luôn bắt đầu bằng Home:
 * - Page (và post type phân cấp): Home / trang cha… / trang hiện tại.
 * - Trang chủ tĩnh: chỉ "Home".
 * - Bài viết: giống header bài (puppy_get_post_breadcrumbs(): Home / chuyên mục / bài).
 * - Trang hub / chuyên mục: giống header hub (puppy_get_hub_breadcrumbs()).
 *
 * @package puppy
 */

/**
 * Mục breadcrumb cho block.
 *
 * @param int    $post_id    Bài / trang đang xem (0 = dùng trang đang truy vấn).
 * @param string $home_label Nhãn mục đầu (trống = "Home").
 * @return array[] Mỗi mục { label, url } — mục cuối url rỗng.
 */
function puppy_get_block_breadcrumbs( $post_id = 0, $home_label = '' ) {
	$home_label = trim( wp_strip_all_tags( (string) $home_label ) );
	$home_label = '' !== $home_label ? $home_label : __( 'Home', 'puppy' );
	$items      = array();

	$post = $post_id ? get_post( $post_id ) : null;

	if ( ! $post && ( is_home() || is_category() ) && function_exists( 'puppy_hub_current_context' ) ) {
		$context = puppy_hub_current_context();
		$items   = $context ? puppy_get_hub_breadcrumbs( $context ) : array();
	} elseif ( $post && (int) get_option( 'page_on_front' ) === (int) $post->ID && 'page' === get_option( 'show_on_front' ) ) {
		$items = array(
			array(
				'label' => $home_label,
				'url'   => '',
			),
		);
	} elseif ( $post && is_post_type_hierarchical( $post->post_type ) ) {
		$items = array(
			array(
				'label' => $home_label,
				'url'   => home_url( '/' ),
			),
		);

		foreach ( array_reverse( get_post_ancestors( $post ) ) as $ancestor_id ) {
			if ( 'publish' !== get_post_status( $ancestor_id ) ) {
				continue;
			}
			$items[] = array(
				'label' => get_the_title( $ancestor_id ),
				'url'   => get_permalink( $ancestor_id ),
			);
		}

		$items[] = array(
			'label' => get_the_title( $post ),
			'url'   => '',
		);
	} elseif ( $post ) {
		$items = puppy_get_post_breadcrumbs( $post );
	}

	if ( $items ) {
		$items[0]['label'] = $home_label;
	}

	return $items;
}
