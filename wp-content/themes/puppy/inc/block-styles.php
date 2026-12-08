<?php
/**
 * Block style cho core block dùng trên trang dựng bằng Gutenberg (Styles → chọn style).
 *
 * - core/column "Dính khi cuộn" (`is-style-sticky`): từ 782px (cột đứng cạnh nhau) cột dính dưới header
 *   sticky khi cuộn — cột phải chứa mục lục / card CTA của trang review.
 * - core/list "Checklist ✓" (`is-style-checklist`): mỗi mục có dấu ✓ brand-green, không bullet.
 * - core/image "Bo góc 10px" (`is-style-rounded-ui`): ảnh bo góc chuẩn --radius-ui.
 *
 * Chỉ thêm class (WordPress tự lưu vào markup), không cần JS. CSS: src/css/block-styles.css
 * (import vào main.css và editor.css).
 *
 * @package puppy
 */

/**
 * Đăng ký block style.
 */
function puppy_register_core_block_styles() {
	register_block_style(
		'core/column',
		array(
			'name'  => 'sticky',
			'label' => __( 'Dính khi cuộn', 'puppy' ),
		)
	);

	register_block_style(
		'core/list',
		array(
			'name'  => 'checklist',
			'label' => __( 'Checklist ✓', 'puppy' ),
		)
	);

	register_block_style(
		'core/image',
		array(
			'name'  => 'rounded-ui',
			'label' => __( 'Bo góc 10px', 'puppy' ),
		)
	);
}
add_action( 'init', 'puppy_register_core_block_styles' );
