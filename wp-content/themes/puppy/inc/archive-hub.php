<?php
/**
 * Trang hub "Housebreaking Guides" + trang chuyên mục (home.php, category.php).
 *
 * - Trang hub = **Posts page** (Settings → Reading → "Posts page", ví dụ Page "Housebreaking Guides",
 *   slug housebreaking-guides): hiện tất cả bài, là tab "All Guides". Thay cho trang /category.
 * - Tab = chuyên mục (field `hub_tabs` của trang hub, trống = mọi chuyên mục cấp 1 có bài). Mỗi tab là
 *   trang chuyên mục riêng (URL riêng, phân trang riêng), dùng cùng giao diện với tab đó được chọn.
 *   Chuyên mục con của một tab: tab cha được chọn.
 * - "Ngữ cảnh" (context) của trang = WP_Post (trang hub) hoặc WP_Term (chuyên mục). Field nội dung
 *   (inc/acf/term-fields.php) nhập trên trang hub; chuyên mục để trống field nào thì lấy của trang hub
 *   (trừ tiêu đề / mô tả).
 * - Bài nổi bật: **một bài ghim dùng chung** (ACF `pin_featured`, nhiều bài ghim thì lấy bài mới nhất) hiện ở
 *   trang hub và mọi chuyên mục, kể cả chuyên mục bài không thuộc. Chưa ghim bài nào thì lấy bài mới nhất
 *   của ngữ cảnh. Chỉ hiện ở trang 1 và luôn bị loại khỏi danh sách (mọi trang) để phân trang không lệch —
 *   nên chỉ "biến mất" khỏi danh sách ở trang hub / chuyên mục chứa bài đó.
 * - Chữ dùng chung: Customize → Trang chuyên mục.
 *
 * @package puppy
 */

/**
 * Giá trị mặc định của Customizer "Trang chuyên mục".
 *
 * @return array
 */
function puppy_hub_defaults() {
	return array(
		'puppy_archive_per_page'         => 6,
		'puppy_archive_all_label'        => __( 'All Guides', 'puppy' ),
		'puppy_archive_count_label'      => __( '{count} Guides', 'puppy' ),
		'puppy_archive_stat_count'       => __( 'Published in This Hub', 'puppy' ),
		'puppy_archive_stat_standard'    => __( 'Training Standard', 'puppy' ),
		'puppy_archive_featured_show'    => true,
		'puppy_archive_featured_badge'   => __( 'Start Here • Cornerstone Guide', 'puppy' ),
		'puppy_archive_featured_link'    => __( 'Read the Cornerstone Guide', 'puppy' ),
		'puppy_archive_list_title'       => __( 'All {category}', 'puppy' ),
		'puppy_archive_order_title'      => __( 'New Puppy? Read in This Order', 'puppy' ),
		'puppy_archive_order_text'       => __( 'Follow these three foundational steps before troubleshooting edge cases.', 'puppy' ),
		'puppy_archive_hubs_show'        => true,
		'puppy_archive_hubs_title'       => __( 'Explore Related Puppy Training Hubs', 'puppy' ),
		'puppy_archive_hubs_text'        => __( 'Once housebreaking clicks into place, continue with our adjacent behavioral libraries and independent course evaluations.', 'puppy' ),
		'puppy_archive_hubs_link'        => __( 'Explore {category}', 'puppy' ),
		'puppy_archive_cta_show'         => true,
		'puppy_archive_cta_pattern'      => 0,
		'puppy_archive_cta_title'        => __( 'Want a Day-by-Day Video Roadmap From Week Eight?', 'puppy' ),
		'puppy_archive_cta_text'         => __( 'Pair our free housebreaking checklists with a structured online puppy course—or build your custom daily bathroom timetable in 30 seconds.', 'puppy' ),
		'puppy_archive_cta_button1_text' => __( 'Compare Recommended Courses', 'puppy' ),
		'puppy_archive_cta_button1_url'  => '',
		'puppy_archive_cta_button2_text' => __( 'Build Daily Schedule', 'puppy' ),
		'puppy_archive_cta_button2_url'  => '',
	);
}

/**
 * Đọc theme mod của trang chuyên mục.
 *
 * @param string $key Tên setting.
 * @return mixed
 */
function puppy_hub_mod( $key ) {
	$defaults = puppy_hub_defaults();

	return get_theme_mod( $key, $defaults[ $key ] ?? '' );
}

/**
 * Trang hub = Posts page đã xuất bản (Settings → Reading). Null nếu chưa đặt.
 *
 * @return WP_Post|null
 */
function puppy_hub_page() {
	$page_id = absint( get_option( 'page_for_posts' ) );

	if ( ! $page_id || 'page' !== get_option( 'show_on_front' ) || 'publish' !== get_post_status( $page_id ) ) {
		return null;
	}

	return get_post( $page_id );
}

/**
 * Ngữ cảnh của request hiện tại: trang hub (Posts page) hoặc chuyên mục.
 *
 * @return WP_Post|WP_Term|null
 */
function puppy_hub_current_context() {
	if ( is_home() ) {
		return puppy_hub_page();
	}

	$term = get_queried_object();

	return is_category() && $term instanceof WP_Term ? $term : null;
}

/**
 * Đọc field ACF của ngữ cảnh (fallback meta).
 *
 * @param string          $name    Field name.
 * @param WP_Post|WP_Term $context Trang hub hoặc chuyên mục.
 * @return mixed
 */
function puppy_hub_field( $name, $context ) {
	if ( $context instanceof WP_Term ) {
		return function_exists( 'get_field' ) ? get_field( $name, $context ) : get_term_meta( $context->term_id, $name, true );
	}

	if ( $context instanceof WP_Post ) {
		return function_exists( 'get_field' ) ? get_field( $name, $context->ID ) : get_post_meta( $context->ID, $name, true );
	}

	return '';
}

/**
 * Field của ngữ cảnh; chuyên mục để trống thì lấy của trang hub.
 *
 * @param string          $name    Field name.
 * @param WP_Post|WP_Term $context Ngữ cảnh.
 * @return mixed
 */
function puppy_hub_inherit( $name, $context ) {
	$value = puppy_hub_field( $name, $context );

	if ( ( null === $value || '' === $value || false === $value || array() === $value ) && $context instanceof WP_Term ) {
		$value = puppy_hub_field( $name, puppy_hub_page() );
	}

	return $value;
}

/**
 * Field text (đã trim) có kế thừa từ trang hub.
 *
 * @param string          $name    Field name.
 * @param WP_Post|WP_Term $context Ngữ cảnh.
 * @return string
 */
function puppy_hub_text( $name, $context ) {
	$value = puppy_hub_inherit( $name, $context );

	return is_scalar( $value ) ? trim( (string) $value ) : '';
}

/**
 * Tên ngắn của ngữ cảnh (breadcrumb, "All {category}"): tiêu đề trang / tên chuyên mục.
 *
 * @param WP_Post|WP_Term $context Ngữ cảnh.
 * @return string
 */
function puppy_hub_name( $context ) {
	return $context instanceof WP_Term ? $context->name : get_the_title( $context );
}

/**
 * H1: field `hub_title`, trống = tên.
 *
 * @param WP_Post|WP_Term $context Ngữ cảnh.
 * @return string
 */
function puppy_get_hub_title( $context ) {
	$title = trim( (string) puppy_hub_field( 'hub_title', $context ) );

	return '' !== $title ? $title : puppy_hub_name( $context );
}

/**
 * URL của ngữ cảnh.
 *
 * @param WP_Post|WP_Term $context Ngữ cảnh.
 * @return string
 */
function puppy_hub_url( $context ) {
	$url = $context instanceof WP_Term ? get_category_link( $context ) : get_permalink( $context );

	return is_string( $url ) ? $url : '';
}

/**
 * Tham số query bài của ngữ cảnh (trang hub = mọi bài, chuyên mục = gồm chuyên mục con).
 *
 * @param WP_Post|WP_Term $context Ngữ cảnh.
 * @return array
 */
function puppy_hub_query_args( $context ) {
	$args = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'ignore_sticky_posts' => true,
	);

	if ( $context instanceof WP_Term ) {
		$args['cat'] = $context->term_id;
	}

	return $args;
}

/**
 * Khóa cache của ngữ cảnh.
 *
 * @param WP_Post|WP_Term $context Ngữ cảnh.
 * @return string
 */
function puppy_hub_key( $context ) {
	return $context instanceof WP_Term ? 't' . $context->term_id : 'p' . ( $context ? $context->ID : 0 );
}

/**
 * Số bài đã xuất bản của ngữ cảnh (chuyên mục gồm chuyên mục con, không đếm trùng).
 *
 * @param WP_Post|WP_Term $context Ngữ cảnh.
 * @return int
 */
function puppy_hub_post_count( $context ) {
	static $cache = array();

	$key = puppy_hub_key( $context );

	if ( ! isset( $cache[ $key ] ) ) {
		$query = new WP_Query(
			puppy_hub_query_args( $context ) + array(
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		$cache[ $key ] = (int) $query->found_posts;
	}

	return $cache[ $key ];
}

/**
 * Nhãn số bài, thay {count}.
 *
 * @param WP_Post|WP_Term $context Ngữ cảnh.
 * @return string
 */
function puppy_get_hub_count_label( $context ) {
	$label = puppy_hub_text( 'count_label', $context );

	if ( '' === $label ) {
		$label = (string) puppy_hub_mod( 'puppy_archive_count_label' );
	}

	return str_replace( '{count}', number_format_i18n( puppy_hub_post_count( $context ) ), $label );
}

/**
 * ID bài ghim dùng chung cho mọi trang hub / chuyên mục: bài `pin_featured` mới nhất. 0 = chưa ghim.
 *
 * @return int
 */
function puppy_get_hub_pinned_id() {
	static $pinned = null;

	if ( null === $pinned ) {
		$ids = get_posts(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'ignore_sticky_posts' => true,
				'posts_per_page'      => 1,
				'fields'              => 'ids',
				'no_found_rows'       => true,
				'suppress_filters'    => false,
				'meta_key'            => 'pin_featured', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- 1 truy vấn / trang.
				'meta_value'          => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);

		$pinned = $ids ? (int) $ids[0] : 0;
	}

	return $pinned;
}

/**
 * ID bài nổi bật: bài ghim dùng chung, chưa ghim thì bài mới nhất của ngữ cảnh. 0 = không có / đã tắt.
 *
 * @param WP_Post|WP_Term $context Ngữ cảnh.
 * @return int
 */
function puppy_get_hub_featured_id( $context ) {
	static $cache = array();

	if ( ! $context || ! puppy_hub_mod( 'puppy_archive_featured_show' ) ) {
		return 0;
	}

	$pinned = puppy_get_hub_pinned_id();
	if ( $pinned ) {
		return $pinned;
	}

	$key = puppy_hub_key( $context );
	if ( ! isset( $cache[ $key ] ) ) {
		$ids = get_posts(
			puppy_hub_query_args( $context ) + array(
				'posts_per_page'   => 1,
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => false,
			)
		);

		$cache[ $key ] = $ids ? (int) $ids[0] : 0;
	}

	return $cache[ $key ];
}

/**
 * Query chính của trang hub / chuyên mục: số bài / trang (Customizer), loại bài nổi bật.
 *
 * @param WP_Query $query Query.
 */
function puppy_hub_pre_get_posts( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}

	$context = null;

	if ( $query->is_home() ) {
		$context = puppy_hub_page();
	} elseif ( $query->is_category() ) {
		$context = $query->get_queried_object();
		if ( ! $context instanceof WP_Term ) {
			$slug    = $query->get( 'category_name' );
			$context = $slug ? get_category_by_path( $slug, false ) : get_term( absint( $query->get( 'cat' ) ), 'category' );
		}
	}

	if ( ! $context instanceof WP_Post && ! $context instanceof WP_Term ) {
		return;
	}

	$query->set( 'posts_per_page', max( 1, min( 24, absint( puppy_hub_mod( 'puppy_archive_per_page' ) ) ) ) );
	$query->set( 'ignore_sticky_posts', true );

	// Bài ghim dùng chung: chỉ thực sự bị bớt khỏi danh sách ở hub / chuyên mục chứa bài.
	$featured = puppy_get_hub_featured_id( $context );

	if ( $featured ) {
		$query->set( 'post__not_in', array_merge( (array) $query->get( 'post__not_in' ), array( $featured ) ) );
	}
}
add_action( 'pre_get_posts', 'puppy_hub_pre_get_posts' );

/**
 * Breadcrumb: Home / trang hub / chuyên mục cha… / chuyên mục.
 *
 * @param WP_Post|WP_Term $context Ngữ cảnh.
 * @return array
 */
function puppy_get_hub_breadcrumbs( $context ) {
	$items = array(
		array(
			'label' => __( 'Home', 'puppy' ),
			'url'   => home_url( '/' ),
		),
	);

	if ( $context instanceof WP_Term ) {
		$hub = puppy_hub_page();
		if ( $hub ) {
			$items[] = array(
				'label' => get_the_title( $hub ),
				'url'   => get_permalink( $hub ),
			);
		}

		foreach ( array_reverse( get_ancestors( $context->term_id, 'category', 'taxonomy' ) ) as $ancestor_id ) {
			$ancestor = get_term( $ancestor_id, 'category' );
			if ( $ancestor instanceof WP_Term ) {
				$items[] = array(
					'label' => $ancestor->name,
					'url'   => get_category_link( $ancestor ),
				);
			}
		}
	}

	$items[] = array(
		'label' => puppy_hub_name( $context ),
		'url'   => '',
	);

	return $items;
}

/**
 * Chuyên mục làm tab: field `hub_tabs` của trang hub (theo thứ tự chọn), trống = chuyên mục cấp 1 có bài.
 *
 * @return WP_Term[]
 */
function puppy_get_hub_tab_terms() {
	$ids = array_filter( array_map( 'absint', (array) puppy_hub_field( 'hub_tabs', puppy_hub_page() ) ) );

	$args = $ids
		? array(
			'include' => $ids,
			'orderby' => 'include',
		)
		: array(
			'parent'  => 0,
			'exclude' => array( (int) get_option( 'default_category' ) ),
			'orderby' => 'name',
		);

	$terms = get_terms(
		$args + array(
			'taxonomy'   => 'category',
			'hide_empty' => false,
		)
	);

	return is_wp_error( $terms ) ? array() : $terms;
}

/**
 * Tab: "All Guides" (trang hub) + chuyên mục có bài.
 *
 * @param WP_Post|WP_Term $context Ngữ cảnh.
 * @return array Mỗi tab: label, count, url, current. Rỗng nếu chỉ có 1 tab.
 */
function puppy_get_hub_tabs( $context ) {
	$tabs = array();
	$hub  = puppy_hub_page();

	if ( $hub ) {
		$tabs[] = array(
			'label'   => (string) puppy_hub_mod( 'puppy_archive_all_label' ),
			'count'   => puppy_hub_post_count( $hub ),
			'url'     => get_permalink( $hub ),
			'current' => $context instanceof WP_Post,
		);
	}

	foreach ( puppy_get_hub_tab_terms() as $term ) {
		$count = puppy_hub_post_count( $term );

		if ( ! $count ) {
			continue;
		}

		$tabs[] = array(
			'label'   => $term->name,
			'count'   => $count,
			'url'     => get_category_link( $term ),
			// Đang xem chuyên mục con của tab: tab cha được chọn.
			'current' => $context instanceof WP_Term && ( $term->term_id === $context->term_id || term_is_ancestor_of( $term, $context, 'category' ) ),
		);
	}

	return count( $tabs ) > 1 ? $tabs : array();
}

/**
 * Tham số header (template-parts/archive/hub-header.php).
 *
 * @param WP_Post|WP_Term $context Ngữ cảnh.
 * @return array
 */
function puppy_get_hub_header_args( $context ) {
	$stats = array();

	if ( puppy_hub_post_count( $context ) ) {
		$stats[] = array(
			'label' => (string) puppy_hub_mod( 'puppy_archive_stat_count' ),
			'value' => puppy_get_hub_count_label( $context ),
		);
	}

	$standard = puppy_hub_text( 'hub_standard', $context );
	if ( '' !== $standard ) {
		$stats[] = array(
			'label' => (string) puppy_hub_mod( 'puppy_archive_stat_standard' ),
			'value' => $standard,
		);
	}

	$link_text = puppy_hub_text( 'hub_link_text', $context );
	$link_page = absint( puppy_hub_inherit( 'hub_link_page', $context ) );
	$link_url  = $link_page && 'publish' === get_post_status( $link_page ) ? get_permalink( $link_page ) : '';

	$description = $context instanceof WP_Term
		? term_description( $context )
		: wpautop( (string) puppy_hub_field( 'hub_description', $context ) );

	return array(
		'breadcrumbs' => puppy_get_hub_breadcrumbs( $context ),
		'title'       => puppy_get_hub_title( $context ),
		'description' => $description,
		'stats'       => $stats,
		'link_text'   => '' !== $link_url ? $link_text : '',
		'link_url'    => '' !== $link_text ? $link_url : '',
		'tabs'        => puppy_get_hub_tabs( $context ),
	);
}

/**
 * Dữ liệu hiển thị một bài (thẻ nổi bật, hàng danh sách).
 *
 * @param int|WP_Post $post Bài.
 * @return array
 */
function puppy_get_hub_post_args( $post ) {
	$post = get_post( $post );

	if ( ! $post ) {
		return array();
	}

	$primary = puppy_get_post_primary_category( $post );

	return array(
		'post_id'  => $post->ID,
		'url'      => get_permalink( $post ),
		'title'    => get_the_title( $post ),
		'category' => $primary ? $primary->name : '',
		'read'     => puppy_get_min_read( $post ),
		'excerpt'  => post_password_required( $post ) ? '' : wp_strip_all_tags( (string) $post->post_excerpt ),
	);
}

/**
 * Tham số bài nổi bật (chỉ trang 1). Rỗng nếu không có.
 *
 * @param WP_Post|WP_Term $context Ngữ cảnh.
 * @param int             $paged   Trang hiện tại.
 * @return array
 */
function puppy_get_hub_featured_args( $context, $paged ) {
	$featured = puppy_get_hub_featured_id( $context );

	if ( ! $featured || $paged > 1 ) {
		return array();
	}

	$args = puppy_get_hub_post_args( $featured );

	$points = (string) puppy_get_post_text_field( 'key_points', $featured );
	$points = array_values( array_filter( array_map( 'trim', preg_split( '/\R/', $points ) ) ) );

	$args['badge']     = (string) puppy_hub_mod( 'puppy_archive_featured_badge' );
	$args['points']    = array_slice( $points, 0, 6 );
	$args['link_text'] = (string) puppy_hub_mod( 'puppy_archive_featured_link' );

	return $args;
}

/**
 * Tiêu đề danh sách bài: "All {category}".
 *
 * @param WP_Post|WP_Term $context Ngữ cảnh.
 * @return string
 */
function puppy_get_hub_list_title( $context ) {
	return str_replace( '{category}', puppy_hub_name( $context ), (string) puppy_hub_mod( 'puppy_archive_list_title' ) );
}

/**
 * "New Puppy? Read in This Order": field `reading_order` (chuyên mục trống = của trang hub);
 * không chọn bài nào thì lấy 3 bài đăng sớm nhất.
 *
 * @param WP_Post|WP_Term $context Ngữ cảnh.
 * @return array Rỗng nếu không có bài.
 */
function puppy_get_hub_reading_order_args( $context ) {
	$items = array();
	$ids   = array_filter( array_map( 'absint', (array) puppy_hub_inherit( 'reading_order', $context ) ) );

	// Chưa chọn bài: 3 bài đăng sớm nhất của ngữ cảnh (bài nền tảng).
	if ( ! $ids ) {
		$ids = get_posts(
			puppy_hub_query_args( $context ) + array(
				'posts_per_page'   => 3,
				'orderby'          => 'date',
				'order'            => 'ASC',
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => false,
			)
		);
	}

	foreach ( $ids as $id ) {
		if ( 'publish' !== get_post_status( $id ) ) {
			continue;
		}

		$items[] = array(
			'url'   => get_permalink( $id ),
			'title' => get_the_title( $id ),
			'meta'  => implode( ' • ', array_filter( array( puppy_get_post_text_field( 'short_note', $id ), puppy_get_min_read( $id ) ) ) ),
		);
	}

	if ( ! $items ) {
		return array();
	}

	return array(
		'title'       => (string) puppy_hub_mod( 'puppy_archive_order_title' ),
		'description' => (string) puppy_hub_mod( 'puppy_archive_order_text' ),
		'items'       => $items,
	);
}

/**
 * "Explore Related … Hubs" (section cuối trang): thẻ nhập tay ở field lặp `related_cards`
 * (Dòng nhỏ, Tiêu đề, Mô tả, Text link, Link) của trang hub; chuyên mục để trống thì dùng của trang hub.
 * Chưa nhập thẻ nào: tự lấy 3 chuyên mục cấp 1 khác có nhiều bài nhất (tên, Description, số bài).
 *
 * @param WP_Post|WP_Term $context Ngữ cảnh.
 * @return array
 */
function puppy_get_related_hubs_args( $context ) {
	if ( ! puppy_hub_mod( 'puppy_archive_hubs_show' ) ) {
		return array();
	}

	$cards = array();

	foreach ( (array) puppy_hub_inherit( 'related_cards', $context ) as $row ) {
		$title = is_array( $row ) ? trim( (string) ( $row['title'] ?? '' ) ) : '';

		if ( '' === $title ) {
			continue;
		}

		$cards[] = array(
			'label'       => trim( (string) ( $row['label'] ?? '' ) ),
			'title'       => $title,
			'description' => trim( (string) ( $row['text'] ?? '' ) ),
			'link_text'   => trim( (string) ( $row['link_text'] ?? '' ) ),
			'url'         => trim( (string) ( $row['url'] ?? '' ) ),
		);
	}

	if ( ! $cards ) {
		$exclude = array( (int) get_option( 'default_category' ) );
		if ( $context instanceof WP_Term ) {
			$exclude = array_merge( $exclude, array( $context->term_id ), get_ancestors( $context->term_id, 'category', 'taxonomy' ) );
		}

		$terms = get_terms(
			array(
				'taxonomy'   => 'category',
				'parent'     => 0,
				'exclude'    => $exclude,
				'orderby'    => 'count',
				'order'      => 'DESC',
				'hide_empty' => true,
				'number'     => 3,
			)
		);

		foreach ( is_wp_error( $terms ) ? array() : $terms as $item ) {
			$cards[] = array(
				'label'       => str_replace( '{count}', number_format_i18n( puppy_hub_post_count( $item ) ), (string) puppy_hub_mod( 'puppy_archive_count_label' ) ),
				'title'       => $item->name,
				'description' => wp_strip_all_tags( term_description( $item ) ),
				'link_text'   => str_replace( '{category}', $item->name, (string) puppy_hub_mod( 'puppy_archive_hubs_link' ) ),
				'url'         => get_category_link( $item ),
			);
		}
	}

	if ( ! $cards ) {
		return array();
	}

	return array(
		'title'       => (string) puppy_hub_mod( 'puppy_archive_hubs_title' ),
		'description' => (string) puppy_hub_mod( 'puppy_archive_hubs_text' ),
		'cards'       => array_slice( $cards, 0, 3 ),
	);
}

/**
 * CTA cuối trang: field `cta_pattern` của ngữ cảnh → của trang hub → Customizer; không có pattern nào
 * thì in CTA mặc định (tiêu đề, mô tả, 2 button nhập ở Customize → Trang chuyên mục).
 *
 * @param WP_Post|WP_Term $context Ngữ cảnh.
 */
function puppy_render_hub_cta( $context ) {
	if ( ! puppy_hub_mod( 'puppy_archive_cta_show' ) || puppy_hub_field( 'hide_cta', $context ) ) {
		return;
	}

	$pattern_id = absint( puppy_hub_inherit( 'cta_pattern', $context ) );

	if ( ! $pattern_id ) {
		$pattern_id = absint( puppy_hub_mod( 'puppy_archive_cta_pattern' ) );
	}

	if ( $pattern_id && 'wp_block' === get_post_type( $pattern_id ) && 'publish' === get_post_status( $pattern_id ) ) {
		puppy_render_cta_pattern( $pattern_id );
		return;
	}

	// Chưa chọn pattern: CTA mặc định, nội dung ở Customize → Trang chuyên mục.
	$buttons = array();
	foreach ( array(
		1 => 'primary',
		2 => 'white',
	) as $index => $variant ) {
		$text = trim( (string) puppy_hub_mod( 'puppy_archive_cta_button' . $index . '_text' ) );
		$url  = trim( (string) puppy_hub_mod( 'puppy_archive_cta_button' . $index . '_url' ) );

		if ( '' !== $text && '' !== $url ) {
			$buttons[] = array(
				'text'    => $text,
				'url'     => $url,
				'variant' => $variant,
				'size'    => 'md',
			);
		}
	}

	get_template_part(
		'template-parts/archive/hub-cta',
		null,
		array(
			'title'   => (string) puppy_hub_mod( 'puppy_archive_cta_title' ),
			'text'    => (string) puppy_hub_mod( 'puppy_archive_cta_text' ),
			'buttons' => $buttons,
		)
	);
}

/**
 * Customizer: section "Trang chuyên mục".
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function puppy_hub_customize_register( $wp_customize ) {
	$defaults = puppy_hub_defaults();

	$wp_customize->add_section(
		'puppy_archive',
		array(
			'title'       => __( 'Trang chuyên mục', 'puppy' ),
			'description' => __( 'Chữ dùng chung cho trang hub (Posts page, Settings → Reading) và các trang chuyên mục. Nội dung (tiêu đề H1, Training Standard, link công cụ, tab, Read in This Order, hub liên quan, CTA) nhập khi sửa trang hub; từng chuyên mục ghi đè ở Posts → Categories.', 'puppy' ),
			'priority'    => 36,
		)
	);

	$fields = array(
		'puppy_archive_per_page' => array(
			'label'       => __( 'Số bài mỗi trang', 'puppy' ),
			'type'        => 'number',
			'sanitize'    => 'absint',
			'input_attrs' => array(
				'min' => 1,
				'max' => 24,
			),
		),
		'puppy_archive_all_label' => array(
			'label'    => __( 'Tab đầu tiên (trang hub = tất cả bài)', 'puppy' ),
			'type'     => 'text',
			'sanitize' => 'sanitize_text_field',
		),
		'puppy_archive_count_label' => array(
			'label'       => __( 'Nhãn số bài mặc định', 'puppy' ),
			'description' => __( '{count} = số bài. Từng chuyên mục đổi bằng field “Nhãn số bài”.', 'puppy' ),
			'type'        => 'text',
			'sanitize'    => 'sanitize_text_field',
		),
		'puppy_archive_stat_count' => array(
			'label'    => __( 'Header: nhãn ô số bài', 'puppy' ),
			'type'     => 'text',
			'sanitize' => 'sanitize_text_field',
		),
		'puppy_archive_stat_standard' => array(
			'label'    => __( 'Header: nhãn ô Training Standard', 'puppy' ),
			'type'     => 'text',
			'sanitize' => 'sanitize_text_field',
		),
		'puppy_archive_featured_show' => array(
			'label'    => __( 'Hiện bài nổi bật (bài ghim hoặc mới nhất)', 'puppy' ),
			'type'     => 'checkbox',
			'sanitize' => 'puppy_sanitize_checkbox',
		),
		'puppy_archive_featured_badge' => array(
			'label'    => __( 'Bài nổi bật: badge', 'puppy' ),
			'type'     => 'text',
			'sanitize' => 'sanitize_text_field',
		),
		'puppy_archive_featured_link' => array(
			'label'    => __( 'Bài nổi bật: text link', 'puppy' ),
			'type'     => 'text',
			'sanitize' => 'sanitize_text_field',
		),
		'puppy_archive_list_title' => array(
			'label'       => __( 'Tiêu đề danh sách bài', 'puppy' ),
			'description' => __( '{category} = tên chuyên mục / tiêu đề trang hub.', 'puppy' ),
			'type'        => 'text',
			'sanitize'    => 'sanitize_text_field',
		),
		'puppy_archive_order_title' => array(
			'label'    => __( 'Read in This Order: tiêu đề', 'puppy' ),
			'type'     => 'text',
			'sanitize' => 'sanitize_text_field',
		),
		'puppy_archive_order_text' => array(
			'label'    => __( 'Read in This Order: mô tả', 'puppy' ),
			'type'     => 'textarea',
			'sanitize' => 'sanitize_textarea_field',
		),
		'puppy_archive_hubs_show' => array(
			'label'    => __( 'Hiện “Explore Related Hubs”', 'puppy' ),
			'type'     => 'checkbox',
			'sanitize' => 'puppy_sanitize_checkbox',
		),
		'puppy_archive_hubs_title' => array(
			'label'    => __( 'Related Hubs: tiêu đề', 'puppy' ),
			'type'     => 'text',
			'sanitize' => 'sanitize_text_field',
		),
		'puppy_archive_hubs_text' => array(
			'label'    => __( 'Related Hubs: mô tả', 'puppy' ),
			'type'     => 'textarea',
			'sanitize' => 'sanitize_textarea_field',
		),
		'puppy_archive_hubs_link' => array(
			'label'       => __( 'Related Hubs: text link mặc định', 'puppy' ),
			'description' => __( '{category} = tên chuyên mục. Chỉ dùng cho thẻ tự lấy (khi chưa nhập thẻ ở trang hub).', 'puppy' ),
			'type'        => 'text',
			'sanitize'    => 'sanitize_text_field',
		),
		'puppy_archive_cta_show' => array(
			'label'    => __( 'CTA cuối trang: hiện', 'puppy' ),
			'type'     => 'checkbox',
			'sanitize' => 'puppy_sanitize_checkbox',
		),
		'puppy_archive_cta_pattern' => array(
			'label'       => __( 'CTA cuối trang: Synced Pattern', 'puppy' ),
			'description' => __( 'Tạo / sửa ở Appearance → Patterns (bật Synced). Từng chuyên mục có thể chọn pattern khác.', 'puppy' ),
			'type'        => 'select',
			'sanitize'    => 'puppy_sanitize_cta_pattern',
			'choices'     => puppy_cta_pattern_choices(),
		),
		'puppy_archive_cta_title'        => array(
			'label'       => __( 'CTA mặc định: tiêu đề', 'puppy' ),
			'description' => __( 'Dùng khi chưa chọn Synced Pattern.', 'puppy' ),
			'type'        => 'text',
			'sanitize'    => 'sanitize_text_field',
		),
		'puppy_archive_cta_text'         => array(
			'label'    => __( 'CTA mặc định: mô tả', 'puppy' ),
			'type'     => 'textarea',
			'sanitize' => 'sanitize_textarea_field',
		),
		'puppy_archive_cta_button1_text' => array(
			'label'    => __( 'CTA mặc định: button chính — text', 'puppy' ),
			'type'     => 'text',
			'sanitize' => 'sanitize_text_field',
		),
		'puppy_archive_cta_button1_url'  => array(
			'label'       => __( 'CTA mặc định: button chính — link', 'puppy' ),
			'description' => __( 'Để trống = ẩn button.', 'puppy' ),
			'type'        => 'url',
			'sanitize'    => 'esc_url_raw',
		),
		'puppy_archive_cta_button2_text' => array(
			'label'    => __( 'CTA mặc định: button phụ (trắng) — text', 'puppy' ),
			'type'     => 'text',
			'sanitize' => 'sanitize_text_field',
		),
		'puppy_archive_cta_button2_url'  => array(
			'label'       => __( 'CTA mặc định: button phụ — link', 'puppy' ),
			'description' => __( 'Để trống = ẩn button.', 'puppy' ),
			'type'        => 'url',
			'sanitize'    => 'esc_url_raw',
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
				'section'     => 'puppy_archive',
				'type'        => $field['type'],
				'choices'     => $field['choices'] ?? array(),
				'input_attrs' => $field['input_attrs'] ?? array(),
			)
		);
	}
}
add_action( 'customize_register', 'puppy_hub_customize_register' );
