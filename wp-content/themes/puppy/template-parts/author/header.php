<?php
/**
 * Header trang tác giả: breadcrumb → ảnh (chữ tắt khi chưa có ảnh) | tên H1, chức danh, giới thiệu,
 * số bài + link (website, Editorial Standards).
 *
 * Dữ liệu: puppy_get_author_header_args() (inc/author.php). Style: src/css/author-page.css.
 *
 * @package puppy
 */

$puppy_args = wp_parse_args(
	$args ?? array(),
	array(
		'breadcrumbs' => array(),
		'name'        => '',
		'initials'    => '',
		'avatar'      => '',
		'headline'    => '',
		'bio'         => '',
		'count'       => '',
		'links'       => array(),
	)
);

if ( '' === trim( (string) $puppy_args['name'] ) ) {
	return;
}

$puppy_links = array_values(
	array_filter(
		(array) $puppy_args['links'],
		static function ( $link ) {
			return '' !== trim( (string) ( $link['text'] ?? '' ) ) && '' !== trim( (string) ( $link['url'] ?? '' ) );
		}
	)
);
?>
<header class="author-header">
	<div class="site-container">
		<?php get_template_part( 'template-parts/components/breadcrumb', null, array( 'items' => $puppy_args['breadcrumbs'] ) ); ?>

		<div class="author-header__grid">
			<div class="author-header__avatar" aria-hidden="true">
				<span class="author-header__initials"><?php echo esc_html( $puppy_args['initials'] ); ?></span>
				<?php
				if ( '' !== $puppy_args['avatar'] ) {
					echo wp_kses(
						$puppy_args['avatar'],
						array(
							'img' => array(
								'src'      => true,
								'srcset'   => true,
								'sizes'    => true,
								'alt'      => true,
								'class'    => true,
								'width'    => true,
								'height'   => true,
								'loading'  => true,
								'decoding' => true,
							),
						)
					);
				}
				?>
			</div>

			<div class="author-header__body">
				<h1 class="author-header__name"><?php echo esc_html( $puppy_args['name'] ); ?></h1>

				<?php if ( '' !== $puppy_args['headline'] ) : ?>
					<p class="author-header__headline"><?php echo esc_html( $puppy_args['headline'] ); ?></p>
				<?php endif; ?>

				<?php if ( '' !== trim( wp_strip_all_tags( (string) $puppy_args['bio'] ) ) ) : ?>
					<div class="author-header__bio"><?php echo wp_kses_post( $puppy_args['bio'] ); ?></div>
				<?php endif; ?>

				<?php if ( '' !== $puppy_args['count'] || $puppy_links ) : ?>
					<div class="author-header__meta">
						<?php if ( '' !== $puppy_args['count'] ) : ?>
							<p class="author-header__count"><?php echo esc_html( $puppy_args['count'] ); ?></p>
						<?php endif; ?>

						<?php foreach ( $puppy_links as $puppy_link ) : ?>
							<a
								class="link-cta author-header__link"
								href="<?php echo esc_url( $puppy_link['url'] ); ?>"
								<?php if ( ! empty( $puppy_link['new_tab'] ) ) : ?>
									target="_blank"
								<?php endif; ?>
								<?php if ( ! empty( $puppy_link['rel'] ) ) : ?>
									rel="<?php echo esc_attr( $puppy_link['rel'] ); ?>"
								<?php endif; ?>
							>
								<?php echo esc_html( $puppy_link['text'] ); ?>
								<?php if ( ! empty( $puppy_link['new_tab'] ) ) : ?>
									<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'puppy' ); ?></span>
								<?php endif; ?>
								<svg class="link-cta__icon" width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 8h10M9 4l4 4-4 4"/></svg>
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
</header>
