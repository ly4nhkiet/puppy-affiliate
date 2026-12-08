<?php
/**
 * Posts page (Settings → Reading → "Posts page"), ví dụ trang "Housebreaking Guides":
 * trang hub hiện tất cả bài + tab chuyên mục (template-parts/archive/hub.php).
 *
 * Khi trang chủ hiện bài mới nhất (không đặt Posts page) thì dùng index.php.
 *
 * @package puppy
 */

$puppy_context = puppy_hub_current_context();

if ( ! $puppy_context ) {
	require get_index_template();
	return;
}

get_header();
get_template_part( 'template-parts/archive/hub', null, array( 'context' => $puppy_context ) );
get_footer();
