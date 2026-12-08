<?php
/**
 * Một bài trong danh sách trang chuyên mục: ảnh (trái từ md) + chuyên mục • thời gian đọc, tiêu đề, excerpt.
 *
 * Dữ liệu: puppy_get_hub_post_args() (inc/archive-hub.php).
 *
 * @package puppy
 */

$puppy_args = wp_parse_args(
	$args ?? array(),
	array(
		'post_id'  => 0,
		'url'      => '',
		'title'    => '',
		'category' => '',
		'read'     => '',
		'excerpt'  => '',
	)
);

if ( ! $puppy_args['post_id'] ) {
	return;
}
?>
<article class="post-row">
	<?php if ( has_post_thumbnail( $puppy_args['post_id'] ) ) : ?>
		<a class="post-row__media" href="<?php echo esc_url( $puppy_args['url'] ); ?>" tabindex="-1" aria-hidden="true">
			<?php
			echo get_the_post_thumbnail( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_the_post_thumbnail() đã escape.
				$puppy_args['post_id'],
				'medium_large',
				array(
					'class'   => 'post-row__img',
					'loading' => 'lazy',
					'sizes'   => '(min-width: 768px) 240px, 100vw',
				)
			);
			?>
		</a>
	<?php endif; ?>

	<div class="post-row__body">
		<?php if ( '' !== $puppy_args['category'] || '' !== $puppy_args['read'] ) : ?>
			<p class="post-row__meta">
				<?php if ( '' !== $puppy_args['category'] ) : ?>
					<span class="post-row__cat"><?php echo esc_html( $puppy_args['category'] ); ?></span>
				<?php endif; ?>
				<?php if ( '' !== $puppy_args['read'] ) : ?>
					<span class="post-row__read"><?php echo esc_html( $puppy_args['read'] ); ?></span>
				<?php endif; ?>
			</p>
		<?php endif; ?>

		<h3 class="post-row__title">
			<a href="<?php echo esc_url( $puppy_args['url'] ); ?>"><?php echo esc_html( $puppy_args['title'] ); ?></a>
		</h3>

		<?php if ( '' !== $puppy_args['excerpt'] ) : ?>
			<p class="post-row__excerpt"><?php echo esc_html( $puppy_args['excerpt'] ); ?></p>
		<?php endif; ?>
	</div>
</article>
