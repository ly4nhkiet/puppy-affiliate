<?php
/**
 * Bài nổi bật đầu trang hub / chuyên mục (bài ghim `pin_featured` dùng chung cho mọi trang, chưa ghim thì bài mới nhất).
 *
 * Ảnh trái | badge + thời gian đọc, tiêu đề, excerpt, danh sách ✓ (`key_points`), CTA link.
 * Dữ liệu: puppy_get_hub_featured_args() (inc/archive-hub.php).
 *
 * @package puppy
 */

$puppy_args = wp_parse_args(
	$args ?? array(),
	array(
		'post_id'   => 0,
		'url'       => '',
		'title'     => '',
		'read'      => '',
		'excerpt'   => '',
		'badge'     => '',
		'points'    => array(),
		'link_text' => '',
	)
);

if ( ! $puppy_args['post_id'] ) {
	return;
}

$puppy_has_image = has_post_thumbnail( $puppy_args['post_id'] );
?>
<section class="hub-featured" aria-labelledby="hub-featured-title">
	<div class="site-container">
		<article class="hub-featured__card<?php echo $puppy_has_image ? ' hub-featured__card--has-media' : ''; ?>">
			<?php if ( $puppy_has_image ) : ?>
				<a class="hub-featured__media" href="<?php echo esc_url( $puppy_args['url'] ); ?>" tabindex="-1" aria-hidden="true">
					<?php
					echo get_the_post_thumbnail( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_the_post_thumbnail() đã escape.
						$puppy_args['post_id'],
						'large',
						array(
							'class'         => 'hub-featured__img',
							'sizes'         => '(min-width: 1024px) 560px, 100vw',
							'fetchpriority' => 'high',
							'loading'       => false,
						)
					);
					?>
				</a>
			<?php endif; ?>

			<div class="hub-featured__body">
				<?php if ( '' !== $puppy_args['badge'] || '' !== $puppy_args['read'] ) : ?>
					<p class="hub-featured__meta">
						<?php
						if ( '' !== $puppy_args['badge'] ) {
							get_template_part(
								'template-parts/components/badge',
								null,
								array(
									'text' => esc_html( $puppy_args['badge'] ),
									'size' => 'sm',
								)
							);
						}
						?>
						<?php if ( '' !== $puppy_args['read'] ) : ?>
							<span class="hub-featured__read"><?php echo esc_html( $puppy_args['read'] ); ?></span>
						<?php endif; ?>
					</p>
				<?php endif; ?>

				<h2 class="hub-featured__title" id="hub-featured-title">
					<a href="<?php echo esc_url( $puppy_args['url'] ); ?>"><?php echo esc_html( $puppy_args['title'] ); ?></a>
				</h2>

				<?php if ( '' !== $puppy_args['excerpt'] ) : ?>
					<p class="hub-featured__excerpt"><?php echo esc_html( $puppy_args['excerpt'] ); ?></p>
				<?php endif; ?>

				<?php if ( $puppy_args['points'] ) : ?>
					<ul class="hub-featured__points">
						<?php foreach ( $puppy_args['points'] as $puppy_point ) : ?>
							<li class="hub-featured__point"><?php echo esc_html( $puppy_point ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<?php if ( '' !== $puppy_args['link_text'] ) : ?>
					<a
						class="link-cta hub-featured__link"
						href="<?php echo esc_url( $puppy_args['url'] ); ?>"
						aria-label="<?php echo esc_attr( sprintf( /* translators: 1: link text, 2: post title. */ __( '%1$s: %2$s', 'puppy' ), $puppy_args['link_text'], wp_strip_all_tags( $puppy_args['title'] ) ) ); ?>"
					><?php echo esc_html( $puppy_args['link_text'] ); ?><svg class="link-cta__icon" width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 8h10M9 4l4 4-4 4"/></svg></a>
				<?php endif; ?>
			</div>
		</article>
	</div>
</section>
