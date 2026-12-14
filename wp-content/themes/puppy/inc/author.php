<?php
/**
 * Trang tác giả (author.php) + dữ liệu tác giả dùng chung cho block puppy/author-list.
 *
 * Dữ liệu theo User (Users → Profile, cùng nguồn với hộp tác giả cuối bài — inc/post-author-box.php):
 * - Tên         = Display name publicly as.
 * - Chức danh   = ACF `author_headline`; trống = `author_credential`.
 * - Giới thiệu  = Biographical Info.
 * - Ảnh         = Profile Picture (get_avatar, mặc định Gravatar "blank" trong suốt phủ lên chữ tắt).
 * - Website     = ô Website của User (link "Visit Website" ở header trang tác giả).
 * Số bài = bài (post) đã xuất bản của tác giả. Chỉ tác giả có bài mới có trang (WordPress trả 404 nếu không).
 *
 * Trang tác giả: header (template-parts/author/header.php) → danh sách bài (post-row + pagination, giống trang hub)
 * | cột phải (widget "Sidebar chuyên mục", chưa có thì "Sidebar bài viết"). Style: src/css/author-page.css
 * + class dùng chung của src/css/archive-hub.css (hub-body, hub-list, post-row).
 * Chữ dùng chung: Customize → Trang tác giả.
 *
 * Trang danh sách tác giả = URL `/author/` (rewrite riêng, author base của WordPress):
 * - Đã chọn Page ở Customize → Trang tác giả → "Trang danh sách tác giả": `/author/` hiển thị Page đó (nội dung sửa
 *   bằng Gutenberg, chèn block puppy/author-list), permalink của Page đổi thành `/author/`, URL cũ redirect về.
 * - Chưa chọn: `/author/` hiển thị trang mặc định template-parts/author/directory.php (header + block puppy/author-list).
 *
 * @package puppy
 */

/**
 * Giá trị mặc định của Customizer "Trang tác giả".
 *
 * @return array
 */
function puppy_author_defaults() {
	return array(
		'puppy_author_list_page'    => 0,
		'puppy_authors_title'       => __( 'Meet Our Authors', 'puppy' ),
		'puppy_authors_description' => __( 'Certified trainers and puppy behavior specialists behind every guide.', 'puppy' ),
		'puppy_author_per_page'     => 6,
		'puppy_author_count_label'  => __( '{count} Published Guides', 'puppy' ),
		'puppy_author_list_title'   => __( 'Guides by {name}', 'puppy' ),
		'puppy_author_website_text' => __( 'Visit Website', 'puppy' ),
		'puppy_author_show_link'    => true,
	);
}

/**
 * Đọc theme mod của trang tác giả.
 *
 * @param string $key Tên setting.
 * @return mixed
 */
function puppy_author_mod( $key ) {
	$defaults = puppy_author_defaults();

	return get_theme_mod( $key, $defaults[ $key ] ?? '' );
}

/**
 * Trang danh sách tác giả (Customize → Trang tác giả) đã xuất bản; null nếu chưa chọn.
 *
 * @return WP_Post|null
 */
function puppy_author_list_page() {
	$page_id = absint( puppy_author_mod( 'puppy_author_list_page' ) );

	return $page_id && 'publish' === get_post_status( $page_id ) ? get_post( $page_id ) : null;
}

/**
 * Author base của WordPress (mặc định "author").
 *
 * @return string
 */
function puppy_authors_base() {
	global $wp_rewrite;

	return trim( (string) ( $wp_rewrite->author_base ?? 'author' ), '/' );
}

/**
 * URL trang danh sách tác giả (`/author/`).
 *
 * @return string
 */
function puppy_authors_url() {
	return get_option( 'permalink_structure' )
		? home_url( user_trailingslashit( puppy_authors_base() ) )
		: add_query_arg( 'puppy_authors', '1', home_url( '/' ) );
}

/**
 * Tiêu đề trang danh sách tác giả: tiêu đề Page đã chọn, chưa chọn = Customizer.
 *
 * @return string
 */
function puppy_authors_title() {
	$page = puppy_author_list_page();

	return $page ? get_the_title( $page ) : trim( (string) puppy_author_mod( 'puppy_authors_title' ) );
}

/**
 * Có đang xem trang danh sách tác giả mặc định (chưa chọn Page) không.
 *
 * @return bool
 */
function puppy_is_authors_directory() {
	return (bool) get_query_var( 'puppy_authors' ) && ! puppy_author_list_page();
}

/**
 * Rewrite `/author/` → query var puppy_authors. Tự flush một lần khi rule đổi.
 */
function puppy_authors_rewrite() {
	add_rewrite_rule( '^' . preg_quote( puppy_authors_base(), '#' ) . '/?$', 'index.php?puppy_authors=1', 'top' );

	$version = 'v1-' . puppy_authors_base();
	if ( get_option( 'puppy_authors_rewrite' ) !== $version ) {
		flush_rewrite_rules( false );
		update_option( 'puppy_authors_rewrite', $version, true );
	}
}
add_action( 'init', 'puppy_authors_rewrite' );

/**
 * Query var puppy_authors.
 *
 * @param string[] $vars Query vars.
 * @return string[]
 */
function puppy_authors_query_vars( $vars ) {
	$vars[] = 'puppy_authors';

	return $vars;
}
add_filter( 'query_vars', 'puppy_authors_query_vars' );

/**
 * `/author/` + đã chọn Page → hiển thị Page đó.
 *
 * @param array $query_vars Query vars của request.
 * @return array
 */
function puppy_authors_request( $query_vars ) {
	if ( empty( $query_vars['puppy_authors'] ) ) {
		return $query_vars;
	}

	$page = puppy_author_list_page();

	return $page ? array( 'page_id' => $page->ID ) : $query_vars;
}
add_filter( 'request', 'puppy_authors_request' );

/**
 * Permalink của Page danh sách tác giả = `/author/` (URL cũ được redirect_canonical đưa về).
 *
 * @param string $link    Permalink.
 * @param int    $post_id Page ID.
 * @return string
 */
function puppy_authors_page_link( $link, $post_id ) {
	$page = puppy_author_list_page();

	return $page && (int) $post_id === (int) $page->ID ? puppy_authors_url() : $link;
}
add_filter( 'page_link', 'puppy_authors_page_link', 10, 2 );

/**
 * Trang danh sách mặc định (chưa chọn Page): template riêng, không phải 404 / blog.
 *
 * @param string $template Template.
 * @return string
 */
function puppy_authors_template( $template ) {
	if ( ! puppy_is_authors_directory() ) {
		return $template;
	}

	global $wp_query;
	$wp_query->is_404  = false;
	$wp_query->is_home = false;
	status_header( 200 );

	$directory = locate_template( 'template-parts/author/directory.php' );

	return $directory ? $directory : $template;
}
add_filter( 'template_include', 'puppy_authors_template' );

/**
 * Query chính của trang danh sách mặc định: không cần bài.
 *
 * @param WP_Query $query Query.
 */
function puppy_authors_pre_get_posts( $query ) {
	if ( ! is_admin() && $query->is_main_query() && $query->get( 'puppy_authors' ) ) {
		$query->set( 'posts_per_page', 1 );
		$query->set( 'no_found_rows', true );
	}
}
add_action( 'pre_get_posts', 'puppy_authors_pre_get_posts', 20 );

/**
 * Tiêu đề tab trình duyệt + body class của trang danh sách mặc định.
 *
 * @param array $parts Phần tiêu đề.
 * @return array
 */
function puppy_authors_document_title( $parts ) {
	if ( puppy_is_authors_directory() ) {
		$parts['title'] = puppy_authors_title();
		unset( $parts['tagline'] );
	}

	return $parts;
}
add_filter( 'document_title_parts', 'puppy_authors_document_title' );

/**
 * Body class: bỏ class blog / home của query giả, thêm authors-directory.
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function puppy_authors_body_class( $classes ) {
	if ( ! puppy_is_authors_directory() ) {
		return $classes;
	}

	$classes   = array_diff( $classes, array( 'blog', 'home' ) );
	$classes[] = 'authors-directory';

	return $classes;
}
add_filter( 'body_class', 'puppy_authors_body_class' );

/**
 * Dòng chức danh của tác giả: `author_headline`, trống = `author_credential`.
 *
 * @param int $user_id User ID.
 * @return string
 */
function puppy_get_author_headline( $user_id ) {
	foreach ( array( 'author_headline', 'author_credential' ) as $field ) {
		$value = function_exists( 'get_field' ) ? get_field( $field, 'user_' . $user_id ) : get_user_meta( $user_id, $field, true );
		$value = trim( wp_strip_all_tags( (string) $value ) );

		if ( '' !== $value ) {
			return $value;
		}
	}

	return '';
}

/**
 * Ảnh tác giả (Profile Picture). Rỗng khi site tắt avatar.
 *
 * @param int    $user_id    User ID.
 * @param int    $size       Kích thước (px, ảnh gốc ×2 cho màn hình retina do get_avatar lo).
 * @param string $class_name Class của <img>.
 * @param bool   $lazy       Tải trễ (false cho ảnh đầu trang).
 * @return string HTML.
 */
function puppy_get_author_avatar( $user_id, $size, $class_name, $lazy = true ) {
	if ( ! get_option( 'show_avatars' ) ) {
		return '';
	}

	return (string) get_avatar(
		$user_id,
		$size,
		'blank',
		'',
		array(
			'class'         => $class_name,
			'force_display' => false,
			'loading'       => $lazy ? 'lazy' : 'eager',
		)
	);
}

/**
 * Số bài đã xuất bản của tác giả.
 *
 * @param int $user_id User ID.
 * @return int
 */
function puppy_get_author_post_count( $user_id ) {
	return (int) count_user_posts( $user_id, 'post', true );
}

/**
 * Nhãn số bài ("{count} Published Guides").
 *
 * @param int    $count Số bài.
 * @param string $label Mẫu nhãn ({count}); trống = Customizer.
 * @return string
 */
function puppy_get_author_count_label( $count, $label = '' ) {
	$label = '' !== trim( (string) $label ) ? (string) $label : (string) puppy_author_mod( 'puppy_author_count_label' );

	return trim( str_replace( '{count}', number_format_i18n( $count ), $label ) );
}

/**
 * Danh sách tác giả có bài đã xuất bản.
 *
 * @param array $args include (int[] chọn thủ công, giữ thứ tự; rỗng = mọi tác giả có bài),
 *                    orderby (posts = nhiều bài trước | name), number (tối đa, 0 = tất cả).
 * @return WP_User[]
 */
function puppy_get_authors( $args = array() ) {
	$args    = wp_parse_args(
		$args,
		array(
			'include' => array(),
			'orderby' => 'posts',
			'number'  => 0,
		)
	);
	$include = array_values( array_unique( array_filter( array_map( 'absint', (array) $args['include'] ) ) ) );

	$query = array(
		'has_published_posts' => array( 'post' ),
		'fields'              => 'all',
	);

	if ( $include ) {
		$query['include'] = $include;
		$query['orderby'] = 'include';
	} elseif ( 'name' === $args['orderby'] ) {
		$query['orderby'] = 'display_name';
		$query['order']   = 'ASC';
	} else {
		$query['orderby'] = 'post_count';
		$query['order']   = 'DESC';
	}

	if ( absint( $args['number'] ) ) {
		$query['number'] = absint( $args['number'] );
	}

	return ( new WP_User_Query( $query ) )->get_results();
}

/**
 * Tham số component author-card.php cho một tác giả.
 *
 * @param WP_User $user     Tác giả.
 * @param array   $settings show_headline, show_bio, show_count, count_label, link_text, heading_tag.
 * @return array
 */
function puppy_get_author_card_args( $user, $settings = array() ) {
	$settings = wp_parse_args(
		$settings,
		array(
			'show_headline' => true,
			'show_bio'      => true,
			'show_count'    => true,
			'count_label'   => '',
			'link_text'     => '',
			'heading_tag'   => 'h3',
		)
	);

	$name = (string) $user->display_name;

	return array(
		'name'        => $name,
		'url'         => get_author_posts_url( $user->ID, $user->user_nicename ),
		'initials'    => puppy_get_initials( $name ),
		'avatar'      => puppy_get_author_avatar( $user->ID, 96, 'author-card__photo' ),
		'headline'    => $settings['show_headline'] ? puppy_get_author_headline( $user->ID ) : '',
		'bio'         => $settings['show_bio'] ? trim( wp_strip_all_tags( (string) $user->description ) ) : '',
		'count'       => $settings['show_count'] ? puppy_get_author_count_label( puppy_get_author_post_count( $user->ID ), $settings['count_label'] ) : '',
		'link_text'   => $settings['link_text'],
		'heading_tag' => $settings['heading_tag'],
	);
}

/**
 * Breadcrumb trang tác giả: Home / trang danh sách tác giả (nếu đã chọn) / tên.
 *
 * @param WP_User $user Tác giả.
 * @return array
 */
function puppy_get_author_breadcrumbs( $user ) {
	$items = array(
		array(
			'label' => __( 'Home', 'puppy' ),
			'url'   => home_url( '/' ),
		),
	);

	$list_title = puppy_authors_title();
	if ( '' !== $list_title ) {
		$items[] = array(
			'label' => $list_title,
			'url'   => puppy_authors_url(),
		);
	}

	$items[] = array(
		'label' => $user->display_name,
		'url'   => '',
	);

	return $items;
}

/**
 * Tham số header trang tác giả (template-parts/author/header.php).
 *
 * @param WP_User $user Tác giả.
 * @return array
 */
function puppy_get_author_header_args( $user ) {
	$name  = (string) $user->display_name;
	$links = array();

	$website = esc_url_raw( (string) $user->user_url );
	$text    = trim( (string) puppy_author_mod( 'puppy_author_website_text' ) );
	if ( '' !== $website && '' !== $text ) {
		$links[] = array(
			'text'    => $text,
			'url'     => $website,
			'new_tab' => true,
			'rel'     => 'me noopener',
		);
	}

	// Link "Editorial & Review Standards" dùng chung với hộp tác giả cuối bài (Customize → Bài viết).
	$standards = absint( puppy_author_box_mod( 'puppy_author_box_link_page' ) );
	$text      = trim( (string) puppy_author_box_mod( 'puppy_author_box_link_text' ) );
	if ( puppy_author_mod( 'puppy_author_show_link' ) && $standards && '' !== $text && 'publish' === get_post_status( $standards ) ) {
		$links[] = array(
			'text'    => $text,
			'url'     => get_permalink( $standards ),
			'new_tab' => false,
			'rel'     => '',
		);
	}

	return array(
		'breadcrumbs' => puppy_get_author_breadcrumbs( $user ),
		'name'        => $name,
		'initials'    => puppy_get_initials( $name ),
		'avatar'      => puppy_get_author_avatar( $user->ID, 160, 'author-header__photo', false ),
		'headline'    => puppy_get_author_headline( $user->ID ),
		'bio'         => wpautop( wp_kses_post( (string) $user->description ) ),
		'count'       => puppy_get_author_count_label( puppy_get_author_post_count( $user->ID ) ),
		'links'       => $links,
	);
}

/**
 * Tiêu đề danh sách bài ("Guides by {name}").
 *
 * @param WP_User $user Tác giả.
 * @return string
 */
function puppy_get_author_list_title( $user ) {
	return trim( str_replace( '{name}', $user->display_name, (string) puppy_author_mod( 'puppy_author_list_title' ) ) );
}

/**
 * Query chính của trang tác giả: chỉ bài (post), số bài / trang theo Customizer.
 *
 * @param WP_Query $query Query.
 */
function puppy_author_pre_get_posts( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_author() ) {
		return;
	}

	$query->set( 'post_type', 'post' );
	$query->set( 'posts_per_page', max( 1, min( 24, absint( puppy_author_mod( 'puppy_author_per_page' ) ) ) ) );
	$query->set( 'ignore_sticky_posts', true );
}
add_action( 'pre_get_posts', 'puppy_author_pre_get_posts' );

/**
 * Customizer: section "Trang tác giả".
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function puppy_author_customize_register( $wp_customize ) {
	$defaults = puppy_author_defaults();

	$wp_customize->add_section(
		'puppy_author',
		array(
			'title'       => __( 'Trang tác giả', 'puppy' ),
			'description' => __( 'Trang tác giả (/author/<tên>/) và trang danh sách tác giả (/author/). Tên, ảnh, chức danh, giới thiệu, website nhập ở Users → Profile.', 'puppy' ),
			'priority'    => 37,
		)
	);

	$fields = array(
		'puppy_author_list_page'    => array(
			'label'       => __( 'Trang danh sách tác giả (/author/)', 'puppy' ),
			'description' => __( 'Page này hiển thị tại /author/ (chèn block “Puppy Author List”). Chưa chọn = /author/ dùng trang mặc định với tiêu đề + mô tả bên dưới.', 'puppy' ),
			'type'        => 'dropdown-pages',
			'sanitize'    => 'absint',
		),
		'puppy_authors_title'       => array(
			'label'       => __( 'Trang danh sách mặc định: tiêu đề', 'puppy' ),
			'description' => __( 'Dùng khi chưa chọn Page; cũng là nhãn breadcrumb.', 'puppy' ),
			'type'        => 'text',
			'sanitize'    => 'sanitize_text_field',
		),
		'puppy_authors_description' => array(
			'label'    => __( 'Trang danh sách mặc định: mô tả', 'puppy' ),
			'type'     => 'textarea',
			'sanitize' => 'sanitize_textarea_field',
		),
		'puppy_author_per_page'     => array(
			'label'       => __( 'Số bài mỗi trang', 'puppy' ),
			'type'        => 'number',
			'sanitize'    => 'absint',
			'input_attrs' => array(
				'min' => 1,
				'max' => 24,
			),
		),
		'puppy_author_count_label'  => array(
			'label'       => __( 'Nhãn số bài', 'puppy' ),
			'description' => __( '{count} = số bài đã xuất bản.', 'puppy' ),
			'type'        => 'text',
			'sanitize'    => 'sanitize_text_field',
		),
		'puppy_author_list_title'   => array(
			'label'       => __( 'Tiêu đề danh sách bài', 'puppy' ),
			'description' => __( '{name} = tên tác giả.', 'puppy' ),
			'type'        => 'text',
			'sanitize'    => 'sanitize_text_field',
		),
		'puppy_author_website_text' => array(
			'label'       => __( 'Text link website', 'puppy' ),
			'description' => __( 'Link tới ô Website của User. Trống = ẩn.', 'puppy' ),
			'type'        => 'text',
			'sanitize'    => 'sanitize_text_field',
		),
		'puppy_author_show_link'    => array(
			'label'       => __( 'Hiện link “Editorial & Review Standards”', 'puppy' ),
			'description' => __( 'Text + trang lấy từ Customize → Bài viết (hộp tác giả).', 'puppy' ),
			'type'        => 'checkbox',
			'sanitize'    => 'puppy_sanitize_checkbox',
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
				'section'     => 'puppy_author',
				'type'        => $field['type'],
				'input_attrs' => $field['input_attrs'] ?? array(),
			)
		);
	}
}
add_action( 'customize_register', 'puppy_author_customize_register' );
