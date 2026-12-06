<?php
/**
 * Vite integration.
 *
 * - `npm run dev`: Vite ghi file `hot` (chứa URL dev server) vào thư mục theme.
 *   Khi file này tồn tại, asset được nạp từ dev server (có HMR).
 * - `npm run build`: asset được build vào `dist/`, đọc đường dẫn từ
 *   `dist/.vite/manifest.json`.
 *
 * @package puppy
 */

/**
 * URL của Vite dev server nếu đang chạy `npm run dev`, ngược lại null.
 *
 * @return string|null
 */
function puppy_vite_dev_server_url() {
	static $url = false;

	if ( false === $url ) {
		$url      = null;
		$hot_file = get_template_directory() . '/hot';

		if ( file_exists( $hot_file ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
			$url = untrailingslashit( trim( (string) file_get_contents( $hot_file ) ) );
		}
	}

	return $url ? $url : null;
}

/**
 * Đọc manifest của bản build.
 *
 * @return array
 */
function puppy_vite_manifest() {
	static $manifest = null;

	if ( null === $manifest ) {
		$manifest = array();
		$path     = get_template_directory() . '/dist/.vite/manifest.json';

		if ( file_exists( $path ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
			$decoded  = json_decode( (string) file_get_contents( $path ), true );
			$manifest = is_array( $decoded ) ? $decoded : array();
		}
	}

	return $manifest;
}

/**
 * Nạp một entry của Vite (JS + CSS đi kèm).
 *
 * @param string $entry  Đường dẫn entry tính từ thư mục theme, ví dụ `src/js/main.js`.
 * @param string $handle Handle dùng cho wp_enqueue_*.
 */
function puppy_vite_enqueue( $entry, $handle ) {
	$dev_url = puppy_vite_dev_server_url();

	if ( $dev_url ) {
		wp_enqueue_script_module( 'puppy-vite-client', $dev_url . '/@vite/client', array(), null );
		wp_enqueue_script_module( $handle, $dev_url . '/' . $entry, array(), null );
		return;
	}

	$manifest = puppy_vite_manifest();

	if ( empty( $manifest[ $entry ] ) ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_trigger_error
			trigger_error( esc_html( "Puppy: không tìm thấy '{$entry}' trong manifest. Hãy chạy `npm run build` hoặc `npm run dev`." ), E_USER_WARNING );
		}
		return;
	}

	$chunk    = $manifest[ $entry ];
	$dist_uri = get_template_directory_uri() . '/dist/';

	if ( ! empty( $chunk['css'] ) ) {
		foreach ( $chunk['css'] as $index => $css_file ) {
			wp_enqueue_style( $handle . '-' . $index, $dist_uri . $css_file, array(), null );
		}
	}

	wp_enqueue_script_module( $handle, $dist_uri . $chunk['file'], array(), null );
}

/**
 * Nạp một entry CSS của Vite (ví dụ `src/css/editor.css`).
 *
 * @param string $entry  Đường dẫn entry tính từ thư mục theme.
 * @param string $handle Handle dùng cho wp_enqueue_style.
 */
function puppy_vite_enqueue_style( $entry, $handle ) {
	$dev_url = puppy_vite_dev_server_url();

	if ( $dev_url ) {
		wp_enqueue_style( $handle, $dev_url . '/' . $entry, array(), null );
		return;
	}

	$manifest = puppy_vite_manifest();

	if ( empty( $manifest[ $entry ]['file'] ) ) {
		return;
	}

	wp_enqueue_style( $handle, get_template_directory_uri() . '/dist/' . $manifest[ $entry ]['file'], array(), null );
}

/**
 * URL của một file trong `assets/` (ví dụ ảnh của theme).
 *
 * Bản build dùng file đã được tối ưu trong `dist/`; khi chạy dev dùng file từ dev server.
 *
 * @param string $path Đường dẫn tính từ `assets/`, ví dụ `images/logo.svg`.
 * @return string
 */
function puppy_asset_url( $path ) {
	$path    = ltrim( $path, '/' );
	$dev_url = puppy_vite_dev_server_url();

	if ( $dev_url ) {
		return $dev_url . '/' . $path;
	}

	if ( file_exists( get_template_directory() . '/dist/' . $path ) ) {
		return get_template_directory_uri() . '/dist/' . $path;
	}

	// Chưa build: dùng file gốc.
	return get_template_directory_uri() . '/assets/' . $path;
}
