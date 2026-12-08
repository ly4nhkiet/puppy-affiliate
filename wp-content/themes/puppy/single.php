<?php
/**
 * Bài viết đơn: header (template-parts/post/single-header.php) + thân bài 2 cột
 * (template-parts/post/single-body.php: nội dung bên trái; mục lục + widget area "Sidebar bài viết" bên phải)
 * + bài liên quan + CTA (inc/post-related.php). Không có link bài trước / bài sau.
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/#single-post
 *
 * @package puppy
 */

get_header();

get_template_part( 'template-parts/post/single-header', null, puppy_get_post_header_args( get_queried_object_id() ) );
?>

	<main id="primary" class="site-main">

		<?php
		while ( have_posts() ) :
			the_post();

			// Render nội dung một lần, gắn id cho heading và lấy danh sách mục lục.
			ob_start();
			the_content();
			wp_link_pages(
				array(
					'before' => '<div class="page-links">' . esc_html__( 'Pages:', 'puppy' ),
					'after'  => '</div>',
				)
			);
			$puppy_content = ob_get_clean();
			$puppy_toc     = array( 'items' => array() );

			if ( puppy_toc_enabled_for( get_post() ) ) {
				$puppy_toc     = puppy_toc_process( $puppy_content );
				$puppy_content = $puppy_toc['html'];
			}

			get_template_part(
				'template-parts/post/single-body',
				null,
				array(
					'post_id' => get_the_ID(),
					'content' => $puppy_content,
					'toc'     => puppy_toc_args( $puppy_toc['items'] ),
				)
			);

		endwhile; // End of the loop.
		?>

	</main><!-- #main -->

<?php
// Cuối bài: bài liên quan + CTA (inc/post-related.php).
puppy_render_related_posts( get_queried_object_id() );
puppy_render_post_cta( get_queried_object_id() );

get_footer();
