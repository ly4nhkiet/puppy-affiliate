<?php
/**
 * Cho phép upload SVG trong Media Library.
 *
 * SVG là file XML có thể chứa JavaScript (XSS), nên:
 * - Chỉ user có quyền `puppy_svg_upload_capability` (mặc định `edit_others_posts`:
 *   Editor, Administrator) mới được upload.
 * - Mọi file SVG được làm sạch bằng enshrined/svg-sanitize trước khi lưu
 *   (bỏ <script>, event handler `on*`, link `javascript:`, tham chiếu remote…).
 *   File không làm sạch được sẽ bị từ chối.
 * - Không hỗ trợ SVGZ (nén gzip).
 *
 * Cần chạy `composer install` trong thư mục theme; thiếu thư viện thì
 * tính năng tự tắt (SVG vẫn bị WordPress chặn như mặc định).
 *
 * @package puppy
 */

/**
 * Thư viện sanitize đã sẵn sàng chưa.
 *
 * @return bool
 */
function puppy_svg_sanitizer_available() {
	return class_exists( '\enshrined\svgSanitize\Sanitizer' );
}

/**
 * User hiện tại có được upload SVG không.
 *
 * @return bool
 */
function puppy_svg_user_can_upload() {
	/**
	 * Capability cần có để upload SVG.
	 *
	 * @param string $capability Mặc định `edit_others_posts` (Editor trở lên).
	 */
	$capability = apply_filters( 'puppy_svg_upload_capability', 'edit_others_posts' );

	return puppy_svg_sanitizer_available() && current_user_can( $capability );
}

/**
 * Thêm SVG vào danh sách MIME được phép.
 *
 * @param array $mimes MIME types.
 * @return array
 */
function puppy_svg_upload_mimes( $mimes ) {
	if ( puppy_svg_user_can_upload() ) {
		$mimes['svg'] = 'image/svg+xml';
	}

	return $mimes;
}
add_filter( 'upload_mimes', 'puppy_svg_upload_mimes' );

/**
 * WordPress kiểm tra nội dung file bằng finfo, thường nhận SVG là `image/svg`,
 * `text/plain` hoặc `text/html` nên từ chối. Xác nhận lại đuôi .svg khi user được phép.
 *
 * @param array    $data     Kết quả kiểm tra: ext, type, proper_filename.
 * @param string   $file     Đường dẫn file tạm.
 * @param string   $filename Tên file.
 * @param string[] $mimes    MIME được phép.
 * @return array
 */
function puppy_svg_check_filetype( $data, $file, $filename, $mimes ) {
	if ( ! empty( $data['ext'] ) && ! empty( $data['type'] ) ) {
		return $data;
	}

	if ( ! puppy_svg_user_can_upload() ) {
		return $data;
	}

	$filetype = wp_check_filetype( $filename, $mimes );

	if ( 'svg' === $filetype['ext'] ) {
		$data['ext']  = 'svg';
		$data['type'] = 'image/svg+xml';
	}

	return $data;
}
add_filter( 'wp_check_filetype_and_ext', 'puppy_svg_check_filetype', 10, 4 );

/**
 * Làm sạch file SVG trước khi WordPress lưu (upload thường và sideload/REST).
 *
 * @param array $file Mảng file từ $_FILES.
 * @return array
 */
function puppy_svg_sanitize_upload( $file ) {
	$ext = strtolower( pathinfo( (string) $file['name'], PATHINFO_EXTENSION ) );

	if ( 'svgz' === $ext ) {
		$file['error'] = __( 'File SVGZ (SVG nén) không được hỗ trợ.', 'puppy' );
		return $file;
	}

	if ( 'svg' !== $ext && 'image/svg+xml' !== ( $file['type'] ?? '' ) ) {
		return $file;
	}

	if ( ! puppy_svg_user_can_upload() ) {
		$file['error'] = __( 'Bạn không có quyền upload file SVG.', 'puppy' );
		return $file;
	}

	if ( ! puppy_svg_sanitize_file( $file['tmp_name'] ) ) {
		$file['error'] = __( 'File SVG không hợp lệ hoặc không thể làm sạch nên đã bị từ chối.', 'puppy' );
	}

	return $file;
}
add_filter( 'wp_handle_upload_prefilter', 'puppy_svg_sanitize_upload' );
add_filter( 'wp_handle_sideload_prefilter', 'puppy_svg_sanitize_upload' );

/**
 * Làm sạch một file SVG tại chỗ.
 *
 * @param string $path Đường dẫn file.
 * @return bool True nếu làm sạch thành công.
 */
function puppy_svg_sanitize_file( $path ) {
	if ( ! puppy_svg_sanitizer_available() || ! is_readable( $path ) ) {
		return false;
	}

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local temp file.
	$dirty = file_get_contents( $path );

	if ( false === $dirty || '' === trim( $dirty ) ) {
		return false;
	}

	// Từ chối file nén gzip đổi đuôi thành .svg.
	if ( 0 === strpos( $dirty, "\x1f\x8b" ) ) {
		return false;
	}

	$sanitizer = new \enshrined\svgSanitize\Sanitizer();
	$sanitizer->removeRemoteReferences( true );
	$sanitizer->minify( true );

	$clean = $sanitizer->sanitize( $dirty );

	if ( false === $clean || '' === trim( $clean ) ) {
		return false;
	}

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- local temp file.
	return false !== file_put_contents( $path, $clean );
}

/**
 * Lấy kích thước SVG từ width/height hoặc viewBox.
 *
 * @param string $path Đường dẫn file.
 * @return array{width:int,height:int}|null
 */
function puppy_svg_dimensions( $path ) {
	if ( ! is_readable( $path ) ) {
		return null;
	}

	$previous = libxml_use_internal_errors( true );
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
	$svg = simplexml_load_string( (string) file_get_contents( $path ), 'SimpleXMLElement', LIBXML_NONET );
	libxml_use_internal_errors( $previous );

	if ( false === $svg ) {
		return null;
	}

	$attrs  = $svg->attributes();
	$width  = isset( $attrs->width ) ? (float) $attrs->width : 0;
	$height = isset( $attrs->height ) ? (float) $attrs->height : 0;

	// width/height dạng % hoặc thiếu → dùng viewBox.
	$is_percent = ( isset( $attrs->width ) && false !== strpos( (string) $attrs->width, '%' ) )
		|| ( isset( $attrs->height ) && false !== strpos( (string) $attrs->height, '%' ) );

	if ( ( ! $width || ! $height || $is_percent ) && isset( $attrs['viewBox'] ) ) {
		$box = preg_split( '/[\s,]+/', trim( (string) $attrs['viewBox'] ) );
		if ( 4 === count( $box ) ) {
			$width  = (float) $box[2];
			$height = (float) $box[3];
		}
	}

	if ( $width <= 0 || $height <= 0 ) {
		return null;
	}

	return array(
		'width'  => (int) round( $width ),
		'height' => (int) round( $height ),
	);
}

/**
 * Lưu width/height vào metadata để Media Library và wp_get_attachment_image() hiển thị đúng.
 *
 * @param array $metadata      Attachment metadata.
 * @param int   $attachment_id Attachment ID.
 * @return array
 */
function puppy_svg_attachment_metadata( $metadata, $attachment_id ) {
	if ( 'image/svg+xml' !== get_post_mime_type( $attachment_id ) ) {
		return $metadata;
	}

	$path = get_attached_file( $attachment_id );
	$size = $path ? puppy_svg_dimensions( $path ) : null;

	if ( ! is_array( $metadata ) ) {
		$metadata = array();
	}

	if ( $size ) {
		$metadata['width']  = $size['width'];
		$metadata['height'] = $size['height'];
	}

	if ( $path ) {
		$metadata['file'] = _wp_relative_upload_path( $path );
	}

	return $metadata;
}
add_filter( 'wp_generate_attachment_metadata', 'puppy_svg_attachment_metadata', 10, 2 );

/**
 * Media Library (JS) cần sizes để hiện preview cho SVG.
 *
 * @param array   $response   Dữ liệu attachment cho JS.
 * @param WP_Post $attachment Attachment.
 * @return array
 */
function puppy_svg_prepare_attachment_for_js( $response, $attachment ) {
	if ( 'image/svg+xml' !== $response['mime'] || ! empty( $response['sizes'] ) ) {
		return $response;
	}

	$width  = ! empty( $response['width'] ) ? (int) $response['width'] : 0;
	$height = ! empty( $response['height'] ) ? (int) $response['height'] : 0;

	if ( ! $width || ! $height ) {
		$size = puppy_svg_dimensions( (string) get_attached_file( $attachment->ID ) );
		if ( $size ) {
			$width  = $size['width'];
			$height = $size['height'];
		}
	}

	$response['sizes'] = array(
		'full' => array(
			'url'         => $response['url'],
			'width'       => $width,
			'height'      => $height,
			'orientation' => $height > $width ? 'portrait' : 'landscape',
		),
	);

	return $response;
}
add_filter( 'wp_prepare_attachment_for_js', 'puppy_svg_prepare_attachment_for_js', 10, 2 );
