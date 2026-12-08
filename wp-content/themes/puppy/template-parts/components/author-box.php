<?php
/**
 * Component: Hộp tác giả ("About the author").
 *
 * Gọi:
 *
 * get_template_part( 'template-parts/components/author-box', null, array(
 *     'name'       => 'Claire Whitaker, CPDT-KA',
 *     'url'        => '…/author/claire/',   // link tên tác giả (rel="author"), rỗng = không link
 *     'initials'   => 'CW',
 *     'avatar'     => '<img …>',            // HTML get_avatar(), rỗng = chỉ chữ tắt
 *     'headline'   => 'Certified Professional Dog Trainer • 11+ Years…',
 *     'bio'        => 'Claire specializes in…',
 *     'link_text'  => 'Read Our Editorial & Review Standards',
 *     'link_url'   => '…',                  // rỗng = không hiện link
 *     'heading_id' => 'author-box-12',
 *     'heading_tag' => 'h2',                // h2 | h3 | h4
 *     'sr_prefix'  => 'About the author:',  // tiền tố chỉ cho trình đọc màn hình, rỗng = không có
 *     'variant'    => 'default',            // default (cuối bài) | card (hộp bo góc, ảnh vuông lớn — block puppy/author-box)
 *     'tags'       => array(),              // hàng nhãn dưới giới thiệu: array( array( 'text' => …, 'variant' => 'plain|green|amber|neutral' ) )
 * ) );
 *
 * Dữ liệu từ puppy_get_author_box_args() (inc/post-author-box.php). Style: src/css/author-box.css.
 *
 * @package puppy
 */

$puppy_args = wp_parse_args(
	$args ?? array(),
	array(
		'name'        => '',
		'url'         => '',
		'initials'    => '',
		'avatar'      => '',
		'headline'    => '',
		'bio'         => '',
		'link_text'   => '',
		'link_url'    => '',
		'heading_id'  => 'author-box',
		'heading_tag' => 'h2',
		'sr_prefix'   => __( 'About the author:', 'puppy' ),
		'variant'     => 'default',
		'tags'        => array(),
	)
);

if ( '' === trim( (string) $puppy_args['name'] ) ) {
	return;
}

$puppy_heading_tag = in_array( $puppy_args['heading_tag'], array( 'h2', 'h3', 'h4' ), true ) ? $puppy_args['heading_tag'] : 'h2';
$puppy_tags        = array_values(
	array_filter(
		(array) $puppy_args['tags'],
		static function ( $tag ) {
			return is_array( $tag ) && '' !== trim( wp_strip_all_tags( (string) ( $tag['text'] ?? '' ) ) );
		}
	)
);
?>
<section class="author-box<?php echo 'card' === $puppy_args['variant'] ? ' author-box--card' : ''; ?>" aria-labelledby="<?php echo esc_attr( $puppy_args['heading_id'] ); ?>">
	<div class="author-box__avatar" aria-hidden="true">
		<span class="author-box__initials"><?php echo esc_html( $puppy_args['initials'] ); ?></span>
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

	<div class="author-box__body">
		<<?php echo esc_html( $puppy_heading_tag ); ?> class="author-box__name" id="<?php echo esc_attr( $puppy_args['heading_id'] ); ?>">
			<?php if ( '' !== trim( (string) $puppy_args['sr_prefix'] ) ) : ?>
				<span class="screen-reader-text"><?php echo esc_html( $puppy_args['sr_prefix'] ); ?> </span>
			<?php endif; ?>
			<?php if ( '' !== $puppy_args['url'] ) : ?>
				<a href="<?php echo esc_url( $puppy_args['url'] ); ?>" rel="author"><?php echo esc_html( $puppy_args['name'] ); ?></a>
			<?php else : ?>
				<?php echo esc_html( $puppy_args['name'] ); ?>
			<?php endif; ?>
		</<?php echo esc_html( $puppy_heading_tag ); ?>>

		<?php if ( '' !== $puppy_args['headline'] ) : ?>
			<p class="author-box__headline"><?php echo wp_kses_post( $puppy_args['headline'] ); ?></p>
		<?php endif; ?>

		<?php if ( '' !== $puppy_args['bio'] ) : ?>
			<p class="author-box__bio"><?php echo wp_kses_post( $puppy_args['bio'] ); ?></p>
		<?php endif; ?>

		<?php if ( $puppy_tags ) : ?>
			<ul class="author-box__tags">
				<?php foreach ( $puppy_tags as $puppy_tag ) : ?>
					<li>
						<?php
						$puppy_tag_variant = in_array( $puppy_tag['variant'] ?? '', array( 'green', 'amber', 'neutral' ), true ) ? $puppy_tag['variant'] : '';
						if ( $puppy_tag_variant ) {
							get_template_part(
								'template-parts/components/badge',
								null,
								array(
									'text'    => $puppy_tag['text'],
									'variant' => $puppy_tag_variant,
								)
							);
						} else {
							echo '<span class="author-box__tag">' . wp_kses_post( $puppy_tag['text'] ) . '</span>';
						}
						?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( '' !== trim( (string) $puppy_args['link_text'] ) && '' !== $puppy_args['link_url'] ) : ?>
			<a class="link-cta author-box__link" href="<?php echo esc_url( $puppy_args['link_url'] ); ?>">
				<?php echo esc_html( $puppy_args['link_text'] ); ?>
				<svg class="link-cta__icon" width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 8h10M9 4l4 4-4 4"/></svg>
			</a>
		<?php endif; ?>
	</div>
</section>
