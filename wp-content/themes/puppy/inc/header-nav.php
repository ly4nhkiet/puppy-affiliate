<?php
/**
 * Menu chính (menu-1) trong header: nhãn, mũi tên dropdown, mô tả mục con.
 *
 * - Mục cấp 1: nhãn bọc trong `.site-nav__label` (gạch chân khi hover / mở),
 *   mục có menu con thêm icon chevron `.site-nav__chevron` (trang trí).
 * - Mục cấp 2: thêm dòng mô tả `.site-nav__desc` lấy từ ô "Description" của
 *   mục menu (Appearance → Menus → Screen Options → bật "Description"); trống thì
 *   lấy Excerpt của Page / Post hoặc Description của chuyên mục được link.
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

	$description = puppy_header_nav_item_description( $menu_item );
	if ( '' !== $description ) {
		$html .= '<span class="site-nav__desc">' . esc_html( $description ) . '</span>';
	}

	return $html;
}
add_filter( 'nav_menu_item_title', 'puppy_header_nav_item_title', 10, 4 );

/**
 * Mô tả mục con: ô "Description" của mục menu; trống thì lấy Excerpt của Page / Post
 * được link, hoặc Description của chuyên mục / thẻ được link (rút gọn 14 từ).
 *
 * @param WP_Post $menu_item Mục menu.
 * @return string Văn bản thuần (chưa escape).
 */
function puppy_header_nav_item_description( $menu_item ) {
	$description = isset( $menu_item->description ) ? trim( wp_strip_all_tags( $menu_item->description ) ) : '';

	if ( '' === $description && ! empty( $menu_item->object_id ) ) {
		if ( 'post_type' === $menu_item->type ) {
			$description = (string) get_post_field( 'post_excerpt', (int) $menu_item->object_id, 'raw' );
		} elseif ( 'taxonomy' === $menu_item->type ) {
			$description = (string) term_description( (int) $menu_item->object_id, $menu_item->object );
		}

		$description = trim( wp_strip_all_tags( $description ) );
		if ( '' !== $description ) {
			$description = wp_trim_words( $description, 14 );
		}
	}

	return $description;
}

/*
 * ---------------------------------------------------------------------------
 * Link "View all …" cuối dropdown.
 *
 * Nhập ở Appearance → Menus, trong mục cấp 1 có menu con: "Link cuối dropdown
 * – text" + "– URL". Thiếu text hoặc URL (hoặc mục không có menu con) = ẩn.
 * Link được thêm vào menu con như một mục cuối, class `site-nav__view-all`.
 * ---------------------------------------------------------------------------
 */

/**
 * Meta key của link "View all".
 *
 * @return array{text: string, url: string}
 */
function puppy_header_view_all_keys() {
	return array(
		'text' => '_puppy_view_all_text',
		'url'  => '_puppy_view_all_url',
	);
}

/**
 * Ô nhập trong màn hình Appearance → Menus (chỉ hiện ở mục cấp 1, xem CSS bên dưới).
 *
 * @param int     $item_id   ID mục menu.
 * @param WP_Post $menu_item Mục menu.
 */
function puppy_header_view_all_fields( $item_id, $menu_item ) {
	$keys = puppy_header_view_all_keys();
	$text = get_post_meta( $item_id, $keys['text'], true );
	$url  = get_post_meta( $item_id, $keys['url'], true );
	?>
	<div class="puppy-view-all-fields description-wide">
		<p class="field-puppy-view-all-text description description-wide">
			<label for="edit-puppy-view-all-text-<?php echo esc_attr( $item_id ); ?>">
				<?php esc_html_e( 'Dropdown footer link – text (e.g. "View all apartment guides")', 'puppy' ); ?><br />
				<input type="text" id="edit-puppy-view-all-text-<?php echo esc_attr( $item_id ); ?>" class="widefat" name="puppy_view_all_text[<?php echo esc_attr( $item_id ); ?>]" value="<?php echo esc_attr( $text ); ?>" />
			</label>
		</p>
		<p class="field-puppy-view-all-url description description-wide">
			<label for="edit-puppy-view-all-url-<?php echo esc_attr( $item_id ); ?>">
				<?php esc_html_e( 'Dropdown footer link – URL (leave text or URL empty to hide)', 'puppy' ); ?><br />
				<input type="url" id="edit-puppy-view-all-url-<?php echo esc_attr( $item_id ); ?>" class="widefat code" name="puppy_view_all_url[<?php echo esc_attr( $item_id ); ?>]" value="<?php echo esc_attr( $url ); ?>" />
			</label>
		</p>
	</div>
	<?php
}
add_action( 'wp_nav_menu_item_custom_fields', 'puppy_header_view_all_fields', 10, 2 );

/**
 * Chỉ hiện ô nhập ở mục cấp 1 (độ sâu đổi khi kéo thả nên ẩn bằng CSS).
 */
function puppy_header_view_all_admin_css() {
	echo '<style>.menu-item:not(.menu-item-depth-0) .puppy-view-all-fields{display:none}</style>';
}
add_action( 'admin_head-nav-menus.php', 'puppy_header_view_all_admin_css' );

/**
 * Lưu link "View all" khi lưu menu (nonce đã được core kiểm tra trong nav-menus.php).
 *
 * @param int $menu_id         ID menu.
 * @param int $menu_item_db_id ID mục menu.
 */
function puppy_header_view_all_save( $menu_id, $menu_item_db_id ) {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce update-nav_menu đã kiểm tra trong core.
	if ( ! isset( $_POST['puppy_view_all_text'] ) && ! isset( $_POST['puppy_view_all_url'] ) ) {
		return;
	}

	$keys = puppy_header_view_all_keys();
	$text = isset( $_POST['puppy_view_all_text'][ $menu_item_db_id ] ) ? sanitize_text_field( wp_unslash( $_POST['puppy_view_all_text'][ $menu_item_db_id ] ) ) : '';
	$url  = isset( $_POST['puppy_view_all_url'][ $menu_item_db_id ] ) ? esc_url_raw( wp_unslash( $_POST['puppy_view_all_url'][ $menu_item_db_id ] ) ) : '';
	// phpcs:enable

	foreach ( array( 'text' => $text, 'url' => $url ) as $field => $value ) {
		if ( '' === $value ) {
			delete_post_meta( $menu_item_db_id, $keys[ $field ] );
		} else {
			update_post_meta( $menu_item_db_id, $keys[ $field ], $value );
		}
	}
}
add_action( 'wp_update_nav_menu_item', 'puppy_header_view_all_save', 10, 2 );

/**
 * Thêm link "View all" làm mục cuối của menu con (menu-1).
 *
 * @param array    $items Danh sách mục menu đã sắp xếp.
 * @param stdClass $args  Tham số wp_nav_menu().
 * @return array
 */
function puppy_header_view_all_items( $items, $args ) {
	if ( ! isset( $args->theme_location ) || 'menu-1' !== $args->theme_location ) {
		return $items;
	}

	$parents_with_children = array();
	foreach ( $items as $item ) {
		if ( $item->menu_item_parent ) {
			$parents_with_children[ (int) $item->menu_item_parent ] = true;
		}
	}

	$keys  = puppy_header_view_all_keys();
	$extra = array();

	foreach ( $items as $item ) {
		$item_id = (int) $item->db_id;
		if ( $item->menu_item_parent || empty( $parents_with_children[ $item_id ] ) ) {
			continue;
		}

		$text = get_post_meta( $item_id, $keys['text'], true );
		$url  = get_post_meta( $item_id, $keys['url'], true );
		if ( '' === trim( (string) $text ) || '' === trim( (string) $url ) ) {
			continue;
		}

		$fake_id = 900000000 + $item_id;

		$extra[] = new WP_Post(
			(object) array(
				'ID'               => $fake_id,
				'db_id'            => $fake_id,
				'post_type'        => 'nav_menu_item',
				'post_title'       => $text,
				'title'            => $text,
				'url'              => $url,
				'menu_item_parent' => (string) $item_id,
				'object_id'        => $fake_id,
				'object'           => 'custom',
				'type'             => 'custom',
				'type_label'       => '',
				'target'           => '',
				'attr_title'       => '',
				'description'      => '',
				'xfn'              => '',
				'classes'          => array( 'menu-item', 'site-nav__view-all' ),
				'current'          => false,
			)
		);
	}

	return $extra ? array_merge( $items, $extra ) : $items;
}
add_filter( 'wp_nav_menu_objects', 'puppy_header_view_all_items', 10, 2 );

/*
 * ---------------------------------------------------------------------------
 * Ẩn / hiện mục menu theo thiết bị.
 *
 * Appearance → Menus, trong mỗi mục: "Hiển thị trên" = mọi thiết bị | chỉ desktop
 * (≥ 1024px, menu nằm ngang) | chỉ mobile / tablet (< 1024px, menu trong panel).
 * Lưu meta `_puppy_menu_visibility`, frontend thêm class
 * `menu-item--desktop-only` / `menu-item--mobile-only` (CSS: src/css/header.css),
 * áp dụng cho mọi menu.
 * ---------------------------------------------------------------------------
 */

/**
 * Lựa chọn hiển thị của mục menu.
 *
 * @return array<string, string>
 */
function puppy_menu_visibility_choices() {
	return array(
		''        => __( 'All devices', 'puppy' ),
		'desktop' => __( 'Desktop only (≥ 1024px)', 'puppy' ),
		'mobile'  => __( 'Mobile & tablet only (< 1024px)', 'puppy' ),
	);
}

/**
 * Ô chọn trong màn hình Appearance → Menus.
 *
 * @param int $item_id ID mục menu.
 */
function puppy_menu_visibility_field( $item_id ) {
	$value = (string) get_post_meta( $item_id, '_puppy_menu_visibility', true );
	?>
	<p class="field-puppy-visibility description description-wide">
		<label for="edit-puppy-visibility-<?php echo esc_attr( $item_id ); ?>">
			<?php esc_html_e( 'Show on', 'puppy' ); ?><br />
			<select id="edit-puppy-visibility-<?php echo esc_attr( $item_id ); ?>" class="widefat" name="puppy_menu_visibility[<?php echo esc_attr( $item_id ); ?>]">
				<?php foreach ( puppy_menu_visibility_choices() as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $value, $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
	</p>
	<?php
}
add_action( 'wp_nav_menu_item_custom_fields', 'puppy_menu_visibility_field', 20 );

/**
 * Lưu lựa chọn hiển thị (nonce đã được core kiểm tra trong nav-menus.php).
 *
 * @param int $menu_id         ID menu.
 * @param int $menu_item_db_id ID mục menu.
 */
function puppy_menu_visibility_save( $menu_id, $menu_item_db_id ) {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce update-nav_menu đã kiểm tra trong core.
	if ( ! isset( $_POST['puppy_menu_visibility'][ $menu_item_db_id ] ) ) {
		return;
	}

	$value = sanitize_key( wp_unslash( $_POST['puppy_menu_visibility'][ $menu_item_db_id ] ) );
	// phpcs:enable

	if ( '' === $value || ! array_key_exists( $value, puppy_menu_visibility_choices() ) ) {
		delete_post_meta( $menu_item_db_id, '_puppy_menu_visibility' );
	} else {
		update_post_meta( $menu_item_db_id, '_puppy_menu_visibility', $value );
	}
}
add_action( 'wp_update_nav_menu_item', 'puppy_menu_visibility_save', 10, 2 );

/**
 * Thêm class ẩn / hiện theo thiết bị vào mục menu.
 *
 * @param string[] $classes   Class của <li>.
 * @param WP_Post  $menu_item Mục menu.
 * @return string[]
 */
function puppy_menu_visibility_class( $classes, $menu_item ) {
	if ( empty( $menu_item->db_id ) ) {
		return $classes;
	}

	$value = (string) get_post_meta( (int) $menu_item->db_id, '_puppy_menu_visibility', true );

	if ( 'desktop' === $value || 'mobile' === $value ) {
		$classes[] = 'menu-item--' . $value . '-only';
	}

	return $classes;
}
add_filter( 'nav_menu_css_class', 'puppy_menu_visibility_class', 10, 2 );

/*
 * ---------------------------------------------------------------------------
 * Kiểu mục menu header (menu-1): thường | nhỏ.
 *
 * Appearance → Menus, mục cấp 1: "Menu style" = Normal | Small link. Lưu meta
 * `_puppy_menu_style`, frontend thêm class `menu-item--small` (CSS: src/css/header.css):
 * panel mobile = các link nhỏ nằm chung một hàng ở cuối menu (đặt chúng cuối danh sách),
 * desktop = chữ cỡ meta. Hay dùng kèm "Show on: Mobile & tablet only".
 * ---------------------------------------------------------------------------
 */

/**
 * Lựa chọn kiểu mục menu.
 *
 * @return array<string, string>
 */
function puppy_menu_style_choices() {
	return array(
		''      => __( 'Normal', 'puppy' ),
		'small' => __( 'Small link (one row at the bottom of the mobile menu)', 'puppy' ),
	);
}

/**
 * Ô chọn trong Appearance → Menus (chỉ hiện ở mục cấp 1).
 *
 * @param int $item_id ID mục menu.
 */
function puppy_menu_style_field( $item_id ) {
	$value = (string) get_post_meta( $item_id, '_puppy_menu_style', true );
	?>
	<p class="field-puppy-menu-style description description-wide">
		<label for="edit-puppy-menu-style-<?php echo esc_attr( $item_id ); ?>">
			<?php esc_html_e( 'Menu style (header)', 'puppy' ); ?><br />
			<select id="edit-puppy-menu-style-<?php echo esc_attr( $item_id ); ?>" class="widefat" name="puppy_menu_style[<?php echo esc_attr( $item_id ); ?>]">
				<?php foreach ( puppy_menu_style_choices() as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $value, $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
	</p>
	<?php
}
add_action( 'wp_nav_menu_item_custom_fields', 'puppy_menu_style_field', 30 );

/**
 * Chỉ hiện ô "Menu style" ở mục cấp 1.
 */
function puppy_menu_style_admin_css() {
	echo '<style>.menu-item:not(.menu-item-depth-0) .field-puppy-menu-style{display:none}</style>';
}
add_action( 'admin_head-nav-menus.php', 'puppy_menu_style_admin_css' );

/**
 * Lưu kiểu mục menu (nonce đã được core kiểm tra trong nav-menus.php).
 *
 * @param int $menu_id         ID menu.
 * @param int $menu_item_db_id ID mục menu.
 */
function puppy_menu_style_save( $menu_id, $menu_item_db_id ) {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce update-nav_menu đã kiểm tra trong core.
	if ( ! isset( $_POST['puppy_menu_style'][ $menu_item_db_id ] ) ) {
		return;
	}

	$value = sanitize_key( wp_unslash( $_POST['puppy_menu_style'][ $menu_item_db_id ] ) );
	// phpcs:enable

	if ( '' === $value || ! array_key_exists( $value, puppy_menu_style_choices() ) ) {
		delete_post_meta( $menu_item_db_id, '_puppy_menu_style' );
	} else {
		update_post_meta( $menu_item_db_id, '_puppy_menu_style', $value );
	}
}
add_action( 'wp_update_nav_menu_item', 'puppy_menu_style_save', 10, 2 );

/**
 * Thêm class `menu-item--small` cho mục cấp 1 của menu header.
 *
 * @param string[] $classes   Class của <li>.
 * @param WP_Post  $menu_item Mục menu.
 * @param stdClass $args      Tham số wp_nav_menu().
 * @param int      $depth     Cấp của mục.
 * @return string[]
 */
function puppy_menu_style_class( $classes, $menu_item, $args, $depth ) {
	if ( 0 !== (int) $depth || empty( $menu_item->db_id ) || ! isset( $args->theme_location ) || 'menu-1' !== $args->theme_location ) {
		return $classes;
	}

	if ( 'small' === get_post_meta( (int) $menu_item->db_id, '_puppy_menu_style', true ) ) {
		$classes[] = 'menu-item--small';
	}

	return $classes;
}
add_filter( 'nav_menu_css_class', 'puppy_menu_style_class', 10, 4 );
