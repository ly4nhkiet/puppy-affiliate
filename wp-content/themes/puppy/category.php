<?php
/**
 * Trang chuyên mục — cùng giao diện với trang hub (template-parts/archive/hub.php), tab của chuyên mục được chọn.
 *
 * @package puppy
 */

$puppy_context = puppy_hub_current_context();

if ( ! $puppy_context ) {
	require get_query_template( 'archive' );
	return;
}

get_header();
get_template_part( 'template-parts/archive/hub', null, array( 'context' => $puppy_context ) );
get_footer();
