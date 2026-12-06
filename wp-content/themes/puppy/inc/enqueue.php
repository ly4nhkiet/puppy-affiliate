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
