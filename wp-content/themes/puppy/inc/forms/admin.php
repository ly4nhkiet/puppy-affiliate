<?php
/**
 * Admin của form builder (inc/forms/forms.php).
 *
 * - Forms → Sửa form: meta box "Field" (thêm / xóa / sửa / sắp xếp field — js/admin/form-builder.js,
 *   lưu JSON vào meta `_puppy_form_fields`), "Cài đặt" (`_puppy_form_settings`), "Shortcode" (sidebar).
 * - Danh sách form: cột Shortcode + số Entries (link lọc entry theo form).
 * - Forms → Entries: danh sách entry (cột Form), lọc ?puppy_form=<id>, xem chi tiết (chỉ đọc).
 *
 * @package puppy
 */

/**
 * Meta box.
 */
function puppy_forms_add_meta_boxes() {
	add_meta_box( 'puppy-form-fields', __( 'Field của form', 'puppy' ), 'puppy_forms_render_fields_box', 'puppy_form', 'normal', 'high' );
	add_meta_box( 'puppy-form-settings', __( 'Cài đặt', 'puppy' ), 'puppy_forms_render_settings_box', 'puppy_form', 'normal', 'default' );
	add_meta_box( 'puppy-form-shortcode', __( 'Shortcode', 'puppy' ), 'puppy_forms_render_shortcode_box', 'puppy_form', 'side', 'high' );
	add_meta_box( 'puppy-form-entry', __( 'Nội dung', 'puppy' ), 'puppy_forms_render_entry_box', 'puppy_form_entry', 'normal', 'high' );
}
add_action( 'add_meta_boxes', 'puppy_forms_add_meta_boxes' );

/**
 * Meta box field (builder).
 *
 * @param WP_Post $post Form.
 */
function puppy_forms_render_fields_box( $post ) {
	$fields = get_post_meta( $post->ID, '_puppy_form_fields', true );
	$fields = is_array( $fields ) ? puppy_form_sanitize_fields( $fields ) : puppy_form_sanitize_fields( puppy_form_default_fields() );

	wp_nonce_field( 'puppy_form_save', 'puppy_form_admin_nonce' );
	?>
	<p class="description"><?php esc_html_e( 'Thêm, xóa, sửa và sắp xếp field. Bấm vào tên field để mở / đóng cài đặt. Nhớ bấm Update để lưu.', 'puppy' ); ?></p>
	<div class="puppy-fb" data-form-builder>
		<ol class="puppy-fb__list" data-fb-list></ol>
		<p><button type="button" class="button button-secondary" data-fb-add><?php esc_html_e( '+ Thêm field', 'puppy' ); ?></button></p>
		<textarea name="puppy_form_fields_json" data-fb-json hidden><?php echo esc_textarea( wp_json_encode( $fields ) ); ?></textarea>
	</div>
	<noscript><p><?php esc_html_e( 'Cần bật JavaScript để sửa field.', 'puppy' ); ?></p></noscript>
	<?php
}

/**
 * Meta box cài đặt.
 *
 * @param WP_Post $post Form.
 */
function puppy_forms_render_settings_box( $post ) {
	$settings = puppy_form_get_settings( $post->ID );
	?>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="puppy-form-submit-text"><?php esc_html_e( 'Text nút gửi', 'puppy' ); ?></label></th>
			<td><input type="text" class="regular-text" id="puppy-form-submit-text" name="puppy_form_settings[submit_text]" value="<?php echo esc_attr( $settings['submit_text'] ); ?>"></td>
		</tr>
		<tr>
			<th scope="row"><label for="puppy-form-success"><?php esc_html_e( 'Thông báo khi gửi thành công', 'puppy' ); ?></label></th>
			<td><textarea class="large-text" rows="2" id="puppy-form-success" name="puppy_form_settings[success_message]"><?php echo esc_textarea( $settings['success_message'] ); ?></textarea></td>
		</tr>
		<tr>
			<th scope="row"><label for="puppy-form-email-to"><?php esc_html_e( 'Email nhận thông báo', 'puppy' ); ?></label></th>
			<td>
				<input type="text" class="regular-text" id="puppy-form-email-to" name="puppy_form_settings[email_to]" value="<?php echo esc_attr( $settings['email_to'] ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
				<p class="description"><?php esc_html_e( 'Nhiều email cách nhau bằng dấu phẩy. Trống = email quản trị (Settings → General). Mọi lần gửi đều được lưu ở Forms → Entries kể cả khi email không gửi được.', 'puppy' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="puppy-form-email-subject"><?php esc_html_e( 'Tiêu đề email', 'puppy' ); ?></label></th>
			<td>
				<input type="text" class="regular-text" id="puppy-form-email-subject" name="puppy_form_settings[email_subject]" value="<?php echo esc_attr( $settings['email_subject'] ); ?>">
				<p class="description"><?php esc_html_e( '{site} = tên site, {form} = tên form.', 'puppy' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="puppy-form-style"><?php esc_html_e( 'Kiểu hiển thị', 'puppy' ); ?></label></th>
			<td>
				<select id="puppy-form-style" name="puppy_form_settings[style]">
					<option value="card" <?php selected( $settings['style'], 'card' ); ?>><?php esc_html_e( 'Card (nền kem, viền, bo góc)', 'puppy' ); ?></option>
					<option value="plain" <?php selected( $settings['style'], 'plain' ); ?>><?php esc_html_e( 'Không khung', 'puppy' ); ?></option>
				</select>
			</td>
		</tr>
	</table>
	<?php
}

/**
 * Meta box shortcode.
 *
 * @param WP_Post $post Form.
 */
function puppy_forms_render_shortcode_box( $post ) {
	if ( 'auto-draft' === $post->post_status ) {
		echo '<p>' . esc_html__( 'Lưu form để lấy shortcode.', 'puppy' ) . '</p>';
		return;
	}
	$code = sprintf( '[puppy_form id="%d"]', $post->ID );
	?>
	<input type="text" class="widefat code" readonly value="<?php echo esc_attr( $code ); ?>" onfocus="this.select();" aria-label="<?php esc_attr_e( 'Shortcode', 'puppy' ); ?>">
	<p class="description"><?php esc_html_e( 'Dán vào block Shortcode (hoặc Paragraph) trong trang / bài. Form phải ở trạng thái Published mới hiện.', 'puppy' ); ?></p>
	<p><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=puppy_form_entry&puppy_form=' . $post->ID ) ); ?>"><?php esc_html_e( 'Xem entries của form này →', 'puppy' ); ?></a></p>
	<?php
}

/**
 * Lưu field + cài đặt.
 *
 * @param int $post_id ID form.
 */
function puppy_forms_save( $post_id ) {
	if ( ! isset( $_POST['puppy_form_admin_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['puppy_form_admin_nonce'] ) ), 'puppy_form_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	if ( isset( $_POST['puppy_form_fields_json'] ) ) {
		$fields = json_decode( wp_unslash( $_POST['puppy_form_fields_json'] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON, làm sạch từng field bên dưới.
		if ( is_array( $fields ) ) {
			update_post_meta( $post_id, '_puppy_form_fields', puppy_form_sanitize_fields( $fields ) );
		}
	}

	if ( isset( $_POST['puppy_form_settings'] ) && is_array( $_POST['puppy_form_settings'] ) ) {
		$raw      = wp_unslash( $_POST['puppy_form_settings'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- làm sạch từng khóa bên dưới.
		$defaults = puppy_form_default_settings();
		$settings = array(
			'submit_text'     => sanitize_text_field( $raw['submit_text'] ?? '' ),
			'success_message' => sanitize_textarea_field( $raw['success_message'] ?? '' ),
			'email_to'        => implode( ', ', array_filter( array_map( 'sanitize_email', array_map( 'trim', explode( ',', (string) ( $raw['email_to'] ?? '' ) ) ) ), 'is_email' ) ),
			'email_subject'   => sanitize_text_field( $raw['email_subject'] ?? '' ),
			'style'           => 'plain' === ( $raw['style'] ?? '' ) ? 'plain' : 'card',
		);

		foreach ( array( 'submit_text', 'success_message', 'email_subject' ) as $key ) {
			if ( '' === $settings[ $key ] ) {
				$settings[ $key ] = $defaults[ $key ];
			}
		}

		update_post_meta( $post_id, '_puppy_form_settings', $settings );
	}
}
add_action( 'save_post_puppy_form', 'puppy_forms_save' );

/**
 * Meta box xem entry.
 *
 * @param WP_Post $post Entry.
 */
function puppy_forms_render_entry_box( $post ) {
	$rows = get_post_meta( $post->ID, '_puppy_entry_rows', true );
	$page = get_post_meta( $post->ID, '_puppy_entry_page', true );
	?>
	<table class="widefat striped" role="presentation">
		<tbody>
			<tr>
				<th scope="row" style="width: 12rem;"><?php esc_html_e( 'Form', 'puppy' ); ?></th>
				<td><?php echo $post->post_parent ? esc_html( get_the_title( $post->post_parent ) ) : '—'; ?></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Thời gian', 'puppy' ); ?></th>
				<td><?php echo esc_html( get_the_date( 'Y-m-d H:i', $post ) ); ?></td>
			</tr>
			<?php foreach ( (array) $rows as $row ) : ?>
				<tr>
					<th scope="row"><?php echo esc_html( $row['label'] ?? '' ); ?></th>
					<td><?php echo nl2br( esc_html( '' !== (string) ( $row['value'] ?? '' ) ? $row['value'] : '—' ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			<?php if ( $page ) : ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Trang gửi', 'puppy' ); ?></th>
					<td><a href="<?php echo esc_url( $page ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $page ); ?></a></td>
				</tr>
			<?php endif; ?>
		</tbody>
	</table>
	<?php
}

/**
 * Cột danh sách form.
 *
 * @param array $columns Cột.
 * @return array
 */
function puppy_forms_columns( $columns ) {
	$date = $columns['date'] ?? null;
	unset( $columns['date'] );

	$columns['puppy_shortcode'] = __( 'Shortcode', 'puppy' );
	$columns['puppy_entries']   = __( 'Entries', 'puppy' );
	if ( $date ) {
		$columns['date'] = $date;
	}

	return $columns;
}
add_filter( 'manage_puppy_form_posts_columns', 'puppy_forms_columns' );

/**
 * Nội dung cột danh sách form.
 *
 * @param string $column  Cột.
 * @param int    $post_id ID form.
 */
function puppy_forms_column_content( $column, $post_id ) {
	if ( 'puppy_shortcode' === $column ) {
		printf( '<input type="text" class="code" readonly value="%s" onfocus="this.select();" style="width: 100%%; max-width: 14rem;">', esc_attr( sprintf( '[puppy_form id="%d"]', $post_id ) ) );
	} elseif ( 'puppy_entries' === $column ) {
		$count = count(
			get_posts(
				array(
					'post_type'      => 'puppy_form_entry',
					'post_parent'    => $post_id,
					'post_status'    => 'publish',
					'fields'         => 'ids',
					'posts_per_page' => -1,
					'no_found_rows'  => true,
				)
			)
		);
		printf( '<a href="%s">%d</a>', esc_url( admin_url( 'edit.php?post_type=puppy_form_entry&puppy_form=' . $post_id ) ), (int) $count );
	}
}
add_action( 'manage_puppy_form_posts_custom_column', 'puppy_forms_column_content', 10, 2 );

/**
 * Cột danh sách entry.
 *
 * @param array $columns Cột.
 * @return array
 */
function puppy_form_entries_columns( $columns ) {
	return array(
		'cb'         => $columns['cb'] ?? '',
		'title'      => __( 'Entry', 'puppy' ),
		'puppy_form' => __( 'Form', 'puppy' ),
		'date'       => __( 'Ngày', 'puppy' ),
	);
}
add_filter( 'manage_puppy_form_entry_posts_columns', 'puppy_form_entries_columns' );

/**
 * Nội dung cột entry.
 *
 * @param string $column  Cột.
 * @param int    $post_id ID entry.
 */
function puppy_form_entries_column_content( $column, $post_id ) {
	if ( 'puppy_form' !== $column ) {
		return;
	}
	$form_id = (int) wp_get_post_parent_id( $post_id );
	if ( $form_id ) {
		printf( '<a href="%s">%s</a>', esc_url( admin_url( 'edit.php?post_type=puppy_form_entry&puppy_form=' . $form_id ) ), esc_html( get_the_title( $form_id ) ) );
	} else {
		echo '—';
	}
}
add_action( 'manage_puppy_form_entry_posts_custom_column', 'puppy_form_entries_column_content', 10, 2 );

/**
 * Lọc entry theo form (?puppy_form=<id>).
 *
 * @param WP_Query $query Query.
 */
function puppy_form_entries_filter( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || 'puppy_form_entry' !== $query->get( 'post_type' ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chỉ lọc danh sách.
	$form_id = isset( $_GET['puppy_form'] ) ? absint( $_GET['puppy_form'] ) : 0;
	if ( $form_id ) {
		$query->set( 'post_parent', $form_id );
	}
}
add_action( 'pre_get_posts', 'puppy_form_entries_filter' );

/**
 * Dropdown lọc entry theo form.
 *
 * @param string $post_type Post type đang xem.
 */
function puppy_form_entries_filter_dropdown( $post_type ) {
	if ( 'puppy_form_entry' !== $post_type ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chỉ lọc danh sách.
	$current = isset( $_GET['puppy_form'] ) ? absint( $_GET['puppy_form'] ) : 0;
	$forms   = get_posts(
		array(
			'post_type'      => 'puppy_form',
			'post_status'    => array( 'publish', 'draft', 'private' ),
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
	?>
	<label class="screen-reader-text" for="puppy-form-filter"><?php esc_html_e( 'Lọc theo form', 'puppy' ); ?></label>
	<select name="puppy_form" id="puppy-form-filter">
		<option value=""><?php esc_html_e( 'Tất cả form', 'puppy' ); ?></option>
		<?php foreach ( $forms as $form ) : ?>
			<option value="<?php echo esc_attr( (string) $form->ID ); ?>" <?php selected( $current, $form->ID ); ?>><?php echo esc_html( get_the_title( $form ) ); ?></option>
		<?php endforeach; ?>
	</select>
	<?php
}
add_action( 'restrict_manage_posts', 'puppy_form_entries_filter_dropdown' );

/**
 * Script + style của builder.
 *
 * @param string $hook Trang admin.
 */
function puppy_forms_admin_assets( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen || 'puppy_form' !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}

	$js  = get_template_directory() . '/js/admin/form-builder.js';
	$css = get_template_directory() . '/js/admin/form-builder.css';

	wp_enqueue_style( 'puppy-form-builder', get_template_directory_uri() . '/js/admin/form-builder.css', array(), file_exists( $css ) ? (string) filemtime( $css ) : _S_VERSION );
	wp_enqueue_script( 'puppy-form-builder', get_template_directory_uri() . '/js/admin/form-builder.js', array(), file_exists( $js ) ? (string) filemtime( $js ) : _S_VERSION, true );
	wp_localize_script(
		'puppy-form-builder',
		'puppyFormBuilder',
		array(
			'types'   => puppy_form_field_types(),
			'strings' => array(
				'newField'    => __( 'Field mới', 'puppy' ),
				'type'        => __( 'Kiểu', 'puppy' ),
				'label'       => __( 'Nhãn', 'puppy' ),
				'key'         => __( 'Tên field (key)', 'puppy' ),
				'keyHelp'     => __( 'Chữ thường, số, gạch dưới; dùng trong email / entry. Trống = tự tạo từ nhãn.', 'puppy' ),
				'placeholder' => __( 'Placeholder', 'puppy' ),
				'help'        => __( 'Ghi chú dưới field', 'puppy' ),
				'options'     => __( 'Lựa chọn (mỗi dòng một lựa chọn)', 'puppy' ),
				'required'    => __( 'Bắt buộc', 'puppy' ),
				'width'       => __( 'Độ rộng (tablet / desktop)', 'puppy' ),
				'full'        => __( 'Cả hàng', 'puppy' ),
				'half'        => __( 'Nửa hàng', 'puppy' ),
				'up'          => __( 'Lên', 'puppy' ),
				'down'        => __( 'Xuống', 'puppy' ),
				'remove'      => __( 'Xóa', 'puppy' ),
				'confirm'     => __( 'Xóa field này?', 'puppy' ),
				'empty'       => __( 'Chưa có field nào. Bấm "+ Thêm field".', 'puppy' ),
				'reqMark'     => __( 'bắt buộc', 'puppy' ),
			),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'puppy_forms_admin_assets' );
