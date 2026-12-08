<?php
/**
 * "Explore Related Puppy Training Hubs" — section cuối trang, nền paper-stone, tối đa 3 thẻ
 * (nhập ở field lặp `related_cards` của trang hub; chưa nhập thì tự lấy chuyên mục khác).
 *
 * Dữ liệu: puppy_get_related_hubs_args() (inc/archive-hub.php).
 *
 * @package puppy
 */

$puppy_args = wp_parse_args(
	$args ?? array(),
	array(
		'title'       => '',
		'description' => '',
		'cards'       => array(),
	)
);

if ( ! $puppy_args['cards'] ) {
	return;
}
?>
<section class="related-hubs" aria-label="<?php echo esc_attr( $puppy_args['title'] ); ?>">
	<div class="site-container">
		<?php
		get_template_part(
			'template-parts/components/section-header',
			null,
			array(
				'heading'     => esc_html( $puppy_args['title'] ),
				'description' => esc_html( $puppy_args['description'] ),
				'level'       => 2,
				'class'       => 'related-hubs__header',
			)
		);
		?>

		<div class="related-hubs__wrap">
			<ul class="related-hubs__list">
				<?php foreach ( $puppy_args['cards'] as $puppy_card ) : ?>
					<li class="related-hubs__card">
						<?php if ( '' !== $puppy_card['label'] ) : ?>
							<p class="related-hubs__label"><?php echo esc_html( $puppy_card['label'] ); ?></p>
						<?php endif; ?>
						<h3 class="related-hubs__title"><?php echo esc_html( $puppy_card['title'] ); ?></h3>
						<?php if ( '' !== $puppy_card['description'] ) : ?>
							<p class="related-hubs__text"><?php echo esc_html( $puppy_card['description'] ); ?></p>
						<?php endif; ?>
						<?php if ( '' !== $puppy_card['link_text'] && '' !== $puppy_card['url'] ) : ?>
						<a
							class="link-cta related-hubs__link"
							href="<?php echo esc_url( $puppy_card['url'] ); ?>"
						><?php echo esc_html( $puppy_card['link_text'] ); ?><svg class="link-cta__icon" width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 8h10M9 4l4 4-4 4"/></svg></a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>
</section>
