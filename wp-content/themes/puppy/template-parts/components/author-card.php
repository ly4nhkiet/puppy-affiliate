<?php
/**
 * Component: Thẻ tác giả (danh sách tác giả — block puppy/author-list).
 *
 * Gọi:
 *
 * get_template_part( 'template-parts/components/author-card', null, array(
 *     'name'        => 'Claire Whitaker, CPDT-KA',
 *     'url'         => '…/author/claire/',     // trang tác giả, rỗng = không link
 *     'initials'    => 'CW',
 *     'avatar'      => '<img …>',              // HTML get_avatar(), rỗng = chỉ chữ tắt
 *     'headline'    => 'Certified Professional Dog Trainer',
 *     'bio'         => 'Claire specializes in…', // text thuần, CSS cắt 3 dòng
 *     'count'       => '12 Published Guides',
 *     'link_text'   => 'View Profile & Guides', // CTA link tới trang tác giả, rỗng = ẩn
 *     'heading_tag' => 'h3',                    // h2 | h3 | h4
 * ) );
 *
 * Dữ liệu: puppy_get_author_card_args() (inc/author.php). Style: src/css/blocks/author-list.css.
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
		'count'       => '',
		'link_text'   => '',
		'heading_tag' => 'h3',
	)
);

if ( '' === trim( (string) $puppy_args['name'] ) ) {
	return;
}

$puppy_tag       = in_array( $puppy_args['heading_tag'], array( 'h2', 'h3', 'h4' ), true ) ? $puppy_args['heading_tag'] : 'h3';
$puppy_link_text = trim( (string) $puppy_args['link_text'] );
?>
<article class="author-card">
	<div class="author-card__avatar" aria-hidden="true">
		<span class="author-card__initials"><?php echo esc_html( $puppy_args['initials'] ); ?></span>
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

	<div class="author-card__body">
		<<?php echo esc_html( $puppy_tag ); ?> class="author-card__name">
			<?php if ( '' !== $puppy_args['url'] ) : ?>
				<a href="<?php echo esc_url( $puppy_args['url'] ); ?>"><?php echo esc_html( $puppy_args['name'] ); ?></a>
			<?php else : ?>
				<?php echo esc_html( $puppy_args['name'] ); ?>
			<?php endif; ?>
		</<?php echo esc_html( $puppy_tag ); ?>>

		<?php if ( '' !== $puppy_args['headline'] ) : ?>
			<p class="author-card__headline"><?php echo esc_html( $puppy_args['headline'] ); ?></p>
		<?php endif; ?>

		<?php if ( '' !== $puppy_args['bio'] ) : ?>
			<p class="author-card__bio"><?php echo esc_html( $puppy_args['bio'] ); ?></p>
		<?php endif; ?>

		<?php if ( '' !== $puppy_args['count'] || ( '' !== $puppy_link_text && '' !== $puppy_args['url'] ) ) : ?>
			<div class="author-card__footer">
				<?php if ( '' !== $puppy_args['count'] ) : ?>
					<span class="author-card__count"><?php echo esc_html( $puppy_args['count'] ); ?></span>
				<?php endif; ?>

				<?php if ( '' !== $puppy_link_text && '' !== $puppy_args['url'] ) : ?>
					<a
						class="link-cta author-card__link"
						href="<?php echo esc_url( $puppy_args['url'] ); ?>"
						aria-label="<?php echo esc_attr( sprintf( /* translators: 1: link text, 2: author name. */ __( '%1$s: %2$s', 'puppy' ), $puppy_link_text, $puppy_args['name'] ) ); ?>"
					><?php echo esc_html( $puppy_link_text ); ?><svg class="link-cta__icon" width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 8h10M9 4l4 4-4 4"/></svg></a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</article>
