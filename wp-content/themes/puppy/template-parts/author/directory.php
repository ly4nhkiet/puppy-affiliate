<?php
/**
 * Trang danh sách tác giả mặc định tại `/author/` — dùng khi chưa chọn Page ở Customize → Trang tác giả.
 *
 * Header dùng chung với trang hub (template-parts/archive/hub-header.php: breadcrumb, H1, mô tả)
 * → block puppy/author-list (mọi tác giả có bài, 3 cột). Muốn sửa nội dung bằng Gutenberg thì tạo Page
 * và chọn ở Customizer (inc/author.php).
 *
 * @package puppy
 */

get_header();

get_template_part(
	'template-parts/archive/hub-header',
	null,
	array(
		'breadcrumbs' => array(
			array(
				'label' => __( 'Home', 'puppy' ),
				'url'   => home_url( '/' ),
			),
			array(
				'label' => puppy_authors_title(),
				'url'   => '',
			),
		),
		'title'       => puppy_authors_title(),
		'description' => wpautop( esc_html( (string) puppy_author_mod( 'puppy_authors_description' ) ) ),
	)
);
?>

	<main id="primary" class="site-main authors-main">
		<?php
		echo render_block( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render.php của block đã escape.
			array(
				'blockName'    => 'puppy/author-list',
				'attrs'        => array(
					'columns'    => 3,
					'paddingTop' => 56,
				),
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);
		?>
	</main><!-- #main -->

<?php
get_footer();
