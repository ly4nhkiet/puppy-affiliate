<?php
/**
 * Thân bài viết đơn — 2 cột từ lg: nội dung (trái) + cột phải dính khi cuộn (mục lục + widget area
 * "Sidebar bài viết" — Appearance → Widgets). Dưới lg: mục lục (thu gọn) → nội dung → widget.
 *
 * Nhận $args từ single.php: post_id, content (HTML đã gắn id heading), toc (tham số component toc.php
 * hoặc mảng rỗng). Style: src/css/post-body.css.
 *
 * @package puppy
 */

$puppy_args = wp_parse_args(
	$args ?? array(),
	array(
		'post_id' => 0,
		'content' => '',
		'toc'     => array(),
	)
);

$puppy_post_id     = absint( $puppy_args['post_id'] );
$puppy_has_toc     = ! empty( $puppy_args['toc'] );
$puppy_has_widgets = is_active_sidebar( 'sidebar-post' );
$puppy_thumb_id    = get_post_thumbnail_id( $puppy_post_id );
$puppy_caption     = $puppy_thumb_id ? wp_get_attachment_caption( $puppy_thumb_id ) : '';
?>
<div class="site-container">
	<div class="post-body<?php echo ( $puppy_has_toc || $puppy_has_widgets ) ? ' post-body--has-aside' : ''; ?>">
		<article id="post-<?php echo esc_attr( (string) $puppy_post_id ); ?>" <?php post_class( 'post-body__main', $puppy_post_id ); ?>>
			<?php if ( $puppy_thumb_id && ! post_password_required( $puppy_post_id ) ) : ?>
				<figure class="post-body__media">
					<?php
					echo wp_get_attachment_image(
						$puppy_thumb_id,
						'large',
						false,
						array(
							'class'         => 'post-body__image',
							'fetchpriority' => 'high',
							'loading'       => 'eager',
							'sizes'         => '(min-width: 1024px) 42rem, 100vw',
						)
					);
					?>
					<?php if ( $puppy_caption ) : ?>
						<figcaption class="post-body__caption"><?php echo esc_html( $puppy_caption ); ?></figcaption>
					<?php endif; ?>
				</figure>
			<?php endif; ?>

			<div class="entry-content prose post-body__content">
				<?php echo $puppy_args['content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the_content() đã lọc; chỉ thêm id cho heading. ?>
			</div>

			<?php
			the_post_navigation(
				array(
					'prev_text' => '<span class="nav-subtitle">' . esc_html__( 'Previous:', 'puppy' ) . '</span> <span class="nav-title">%title</span>',
					'next_text' => '<span class="nav-subtitle">' . esc_html__( 'Next:', 'puppy' ) . '</span> <span class="nav-title">%title</span>',
				)
			);

			if ( comments_open( $puppy_post_id ) || get_comments_number( $puppy_post_id ) ) :
				comments_template();
			endif;
			?>
		</article>

		<?php if ( $puppy_has_toc || $puppy_has_widgets ) : ?>
			<aside class="post-body__aside" aria-label="<?php esc_attr_e( 'Article sidebar', 'puppy' ); ?>">
				<?php if ( $puppy_has_toc ) : ?>
					<div class="post-body__toc">
						<?php get_template_part( 'template-parts/components/toc', null, $puppy_args['toc'] ); ?>
					</div>
				<?php endif; ?>

				<?php if ( $puppy_has_widgets ) : ?>
					<div class="post-body__widgets">
						<?php dynamic_sidebar( 'sidebar-post' ); ?>
					</div>
				<?php endif; ?>
			</aside>
		<?php endif; ?>
	</div>
</div>
