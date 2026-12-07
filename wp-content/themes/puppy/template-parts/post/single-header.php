<?php
/**
 * Header của bài viết đơn — nền paper-stone tràn màn hình, nội dung trong site-container.
 *
 * Nhận $args từ puppy_get_post_header_args() (inc/post-header.php). Style: src/css/post-header.css.
 *
 * @package puppy
 */

$puppy_args = wp_parse_args(
	$args ?? array(),
	array(
		'post_id'      => 0,
		'breadcrumbs'  => array(),
		'label'        => '',
		'label_url'    => '',
		'stats'        => array(),
		'title'        => '',
		'lead'         => '',
		'author'       => '',
		'initials'     => '',
		'credential'   => '',
		'review_badge' => '',
		'updated_iso'  => '',
		'updated'      => '',
	)
);

$puppy_stats = array_filter( (array) $puppy_args['stats'] );
?>
<header class="post-header">
	<div class="site-container">
		<div class="post-header__inner">
			<?php
			get_template_part(
				'template-parts/components/breadcrumb',
				null,
				array(
					'items' => $puppy_args['breadcrumbs'],
					'class' => 'post-header__breadcrumb',
				)
			);
			?>

			<?php if ( '' !== $puppy_args['label'] || $puppy_stats ) : ?>
				<p class="post-header__eyebrow">
					<?php if ( '' !== $puppy_args['label'] ) : ?>
						<?php if ( $puppy_args['label_url'] && ! is_wp_error( $puppy_args['label_url'] ) ) : ?>
							<a class="post-header__label" href="<?php echo esc_url( $puppy_args['label_url'] ); ?>"><?php echo esc_html( $puppy_args['label'] ); ?></a>
						<?php else : ?>
							<span class="post-header__label"><?php echo esc_html( $puppy_args['label'] ); ?></span>
						<?php endif; ?>
					<?php endif; ?>
					<?php if ( '' !== $puppy_args['label'] && $puppy_stats ) : ?>
						<span class="post-header__sep" aria-hidden="true">•</span>
					<?php endif; ?>
					<?php if ( $puppy_stats ) : ?>
						<span class="post-header__stats"><?php echo esc_html( implode( ' • ', $puppy_stats ) ); ?></span>
					<?php endif; ?>
				</p>
			<?php endif; ?>

			<h1 class="post-header__title"><?php echo wp_kses_post( $puppy_args['title'] ); ?></h1>

			<?php if ( '' !== trim( $puppy_args['lead'] ) ) : ?>
				<p class="post-header__lead"><?php echo esc_html( $puppy_args['lead'] ); ?></p>
			<?php endif; ?>

			<div class="post-header__byline">
				<?php if ( '' !== $puppy_args['author'] ) : ?>
					<div class="post-header__author">
						<?php if ( '' !== $puppy_args['initials'] ) : ?>
							<span class="post-header__avatar" aria-hidden="true"><?php echo esc_html( $puppy_args['initials'] ); ?></span>
						<?php endif; ?>
						<div class="post-header__author-text">
							<span class="post-header__author-name"><?php echo esc_html( $puppy_args['author'] ); ?></span>
							<?php if ( '' !== $puppy_args['credential'] ) : ?>
								<span class="post-header__credential"><?php echo esc_html( $puppy_args['credential'] ); ?></span>
							<?php endif; ?>
						</div>
					</div>
				<?php endif; ?>

				<?php if ( '' !== $puppy_args['review_badge'] ) : ?>
					<span class="review-badge"><span aria-hidden="true">✓</span> <?php echo esc_html( $puppy_args['review_badge'] ); ?></span>
				<?php endif; ?>

				<?php if ( '' !== $puppy_args['updated'] ) : ?>
					<span class="post-header__updated">
						<?php
						printf(
							/* translators: %s: ngày cập nhật bài. */
							esc_html__( 'Updated %s', 'puppy' ),
							'<time datetime="' . esc_attr( $puppy_args['updated_iso'] ) . '">' . esc_html( $puppy_args['updated'] ) . '</time>'
						);
						?>
					</span>
				<?php endif; ?>
			</div>

			<div class="js-post-disclosure"><?php puppy_render_post_disclosure( $puppy_args['post_id'] ); ?></div>
		</div>
	</div>
</header>
