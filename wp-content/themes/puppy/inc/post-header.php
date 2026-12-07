<?php
/**
 * Header của bài viết đơn (single.php): breadcrumb, chuyên mục + thời gian đọc, tiêu đề,
 * sapo (Excerpt), tác giả (chữ tắt + chức danh), review badge, ngày cập nhật, ghi chú affiliate.
 *
 * Dữ liệu gom ở puppy_get_post_header_args(); markup ở template-parts/post/single-header.php;
 * style ở src/css/post-header.css. Breadcrumb: component template-parts/components/breadcrumb.php.
 *
 * Chuyên mục:
 * - Nhãn xanh trên tiêu đề ("Cornerstone Pillar Guide") = chuyên mục chính của bài
 *   (puppy_get_post_primary_category(): chuyên mục sâu nhất, bỏ Uncategorized).
 * - Breadcrumb giữa ("Housebreaking Guides") = chuyên mục cha của chuyên mục chính; nếu không có cha
 *   thì dùng chuyên mục khác của bài; không có nữa thì dùng chính chuyên mục chính.
 *
 * Field ACF: `breadcrumb_title` (tiêu đề ngắn cuối breadcrumb, trống = tiêu đề bài; đăng ký trong
 * inc/acf/post-fields.php), `min_read`, `review_badge` (field của bài), `author_credential` (field của User).
 *
 * @package puppy
 */

/**
 * Chữ viết tắt của tên (tối đa 2 chữ), ví dụ "Claire Whitaker, CPDT-KA" → "CW".
 * Phần sau dấu phẩy (chứng chỉ) bị bỏ qua.
 *
 * @param string $name Tên hiển thị.
 * @return string
 */
function puppy_get_initials( $name ) {
	$name  = trim( strtok( (string) $name, ',' ) );
	$parts = preg_split( '/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY );

	if ( ! $parts ) {
		return '';
	}

	$first = array_shift( $parts );
	$last  = $parts ? array_pop( $parts ) : '';

	return mb_strtoupper( mb_substr( $first, 0, 1 ) . ( '' !== $last ? mb_substr( $last, 0, 1 ) : '' ) );
}

/**
 * Chuyên mục của bài, bỏ chuyên mục mặc định (Uncategorized).
 *
 * @param WP_Post $post Bài viết.
 * @return WP_Term[]
 */
function puppy_get_post_categories( $post ) {
	$default = (int) get_option( 'default_category' );

	return array_values(
		array_filter(
			get_the_category( $post->ID ),
			static function ( $category ) use ( $default ) {
				return (int) $category->term_id !== $default;
			}
		)
	);
}

/**
 * Chuyên mục chính của bài: chuyên mục sâu nhất (nhiều cấp cha nhất); bằng nhau thì lấy cái đầu.
 *
 * @param int|WP_Post $post Bài viết.
 * @return WP_Term|null
 */
function puppy_get_post_primary_category( $post ) {
	$post = get_post( $post );

	if ( ! $post || 'post' !== $post->post_type ) {
		return null;
	}

	$primary = null;
	$depth   = -1;

	foreach ( puppy_get_post_categories( $post ) as $category ) {
		$level = count( get_ancestors( $category->term_id, 'category', 'taxonomy' ) );
		if ( $level > $depth ) {
			$primary = $category;
			$depth   = $level;
		}
	}

	return $primary;
}

/**
 * Mục breadcrumb của bài: Home / chuyên mục (xem mô tả đầu file) hoặc trang cha / tiêu đề ngắn.
 *
 * @param int|WP_Post $post Bài viết.
 * @return array[] Mỗi mục { label: string, url: string } — mục cuối url rỗng.
 */
function puppy_get_post_breadcrumbs( $post ) {
	$post = get_post( $post );

	if ( ! $post ) {
		return array();
	}

	$items = array(
		array(
			'label' => __( 'Home', 'puppy' ),
			'url'   => home_url( '/' ),
		),
	);

	if ( 'post' === $post->post_type ) {
		$primary = puppy_get_post_primary_category( $post );
		$trail   = array();

		if ( $primary ) {
			$trail = array_reverse( get_ancestors( $primary->term_id, 'category', 'taxonomy' ) );

			if ( ! $trail ) {
				foreach ( puppy_get_post_categories( $post ) as $category ) {
					if ( (int) $category->term_id !== (int) $primary->term_id ) {
						$trail = array( $category->term_id );
						break;
					}
				}
			}

			if ( ! $trail ) {
				$trail = array( $primary->term_id );
			}
		}

		foreach ( $trail as $term_id ) {
			$term = get_term( $term_id, 'category' );
			if ( $term && ! is_wp_error( $term ) ) {
				$items[] = array(
					'label' => $term->name,
					'url'   => get_term_link( $term ),
				);
			}
		}
	} elseif ( is_post_type_hierarchical( $post->post_type ) ) {
		foreach ( array_reverse( get_post_ancestors( $post ) ) as $ancestor_id ) {
			$items[] = array(
				'label' => get_the_title( $ancestor_id ),
				'url'   => get_permalink( $ancestor_id ),
			);
		}
	}

	$short = puppy_get_post_text_field( 'breadcrumb_title', $post );

	$items[] = array(
		'label' => '' !== $short ? $short : get_the_title( $post ),
		'url'   => '',
	);

	return $items;
}

/**
 * Dữ liệu cho template-parts/post/single-header.php.
 *
 * @param int|WP_Post $post Bài viết.
 * @return array
 */
function puppy_get_post_header_args( $post ) {
	$post = get_post( $post );

	if ( ! $post ) {
		return array();
	}

	$author   = get_the_author_meta( 'display_name', $post->post_author );
	$stats    = array_filter( array( puppy_get_min_read( $post ) ) );
	$category = puppy_get_post_primary_category( $post );

	return array(
		'post_id'      => $post->ID,
		'breadcrumbs'  => puppy_get_post_breadcrumbs( $post ),
		'label'        => $category ? $category->name : '',
		'label_url'    => $category ? get_category_link( $category ) : '',
		'stats'        => array_values( $stats ),
		'title'        => get_the_title( $post ),
		'lead'         => has_excerpt( $post ) ? $post->post_excerpt : '',
		'author'       => $author,
		'initials'     => puppy_get_initials( $author ),
		'credential'   => puppy_get_author_credential( $post ),
		'review_badge' => puppy_get_review_badge( $post ),
		'updated_iso'  => get_post_modified_time( 'c', false, $post ),
		'updated'      => get_the_modified_date( __( 'F j, Y', 'puppy' ), $post ),
	);
}
