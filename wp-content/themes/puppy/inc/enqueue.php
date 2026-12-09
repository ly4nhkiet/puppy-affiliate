<?php
/**
 * Enqueue scripts and styles.
 *
 * CSS (Tailwind) được import trong src/js/main.js và build bởi Vite.
 * style.css ở gốc theme chỉ giữ phần header khai báo theme, không được enqueue.
 *
 * @package puppy
 */

/**
 * Enqueue frontend assets.
 */
function puppy_scripts() {
	puppy_vite_enqueue( 'src/js/main.js', 'puppy-main' );

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'puppy_scripts' );

/**
 * Plugin Puppy Potty Schedule Generator: font Fraunces / Plus Jakarta Sans đã tự host trong theme
 * (theme.json → fontFace), không nạp thêm từ Google Fonts. Màu / font của plugin đọc biến
 * --wp--preset--* của theme.json nên tự đổi theo brand.
 */
add_filter( 'ppsg_load_google_fonts', '__return_false' );
