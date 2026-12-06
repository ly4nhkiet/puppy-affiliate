<?php
/**
 * Render block puppy/problem (frontend).
 *
 * Tab (danh sách vấn đề) + panel nội dung. JS: src/js/components/tabs.js ([data-tabs]).
 * Markup phải khớp với phần preview trong index.js.
 *
 * @package puppy
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (không dùng).
 * @var WP_Block $block      Block instance.
 */

$puppy_problem = wp_parse_args(
	$attributes,
	array(
		'layout'            => 'two',
		'tabsPosition'      => 'left',
		'panelHeadingLevel' => 3,
		'tabsLabel'         => '',
		'showImage'         => true,
		'showBadge'         => true,
		'showLink'          => true,
		'whyLabel'          => '',
		'todoLabel'         => '',
		'items'             => array(),
	)
);

// Bỏ mục không có câu hỏi (tab rỗng).
$puppy_items = array_values(
	array_filter(
		(array) $puppy_problem['items'],
		static function ( $item ) {
			return is_array( $item ) && '' !== trim( wp_strip_all_tags( $item['question'] ?? '' ) );
		}
	)
);

if ( ! $puppy_items ) {
	return;
}

$puppy_uid     = wp_unique_id( 'puppy-problem-' );
$puppy_two_col = 'one' !== $puppy_problem['layout'];

$puppy_classes = array( 'block-section', 'problem', $puppy_two_col ? 'problem--two' : 'problem--one' );
if ( $puppy_two_col && 'right' === $puppy_problem['tabsPosition'] ) {
	$puppy_classes[] = 'problem--tabs-right';
}

// Tiêu đề trong panel: mặc định H3 (dưới tiêu đề H2 của block Puppy Section Heading phía trên).
$puppy_panel_tag = 4 === (int) $puppy_problem['panelHeadingLevel'] ? 'h4' : 'h3';

$puppy_arrow = '<svg class="%s" width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 8h10M9 4l4 4-4 4"/></svg>';

$puppy_wrapper = get_block_wrapper_attributes(
	array(
		'class' => implode( ' ', $puppy_classes ),
		'style' => puppy_block_section_style( $puppy_problem, 'paper-white' ),
	)
);
?>
<section <?php echo $puppy_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() đã escape. ?>>
	<div class="site-container">
		<div class="problem__grid" data-tabs>
			<div class="problem__tabs" role="tablist" aria-orientation="vertical" aria-label="<?php echo esc_attr( wp_strip_all_tags( $puppy_problem['tabsLabel'] ) ); ?>">
				<?php foreach ( $puppy_items as $puppy_index => $puppy_item ) : ?>
					<?php $puppy_active = 0 === $puppy_index; ?>
					<button
						type="button"
						class="problem__tab"
						role="tab"
						id="<?php echo esc_attr( "{$puppy_uid}-tab-{$puppy_index}" ); ?>"
						aria-controls="<?php echo esc_attr( "{$puppy_uid}-panel-{$puppy_index}" ); ?>"
						aria-selected="<?php echo $puppy_active ? 'true' : 'false'; ?>"
						tabindex="<?php echo $puppy_active ? '0' : '-1'; ?>"
					>
						<span class="problem__tab-num"><?php echo esc_html( str_pad( (string) ( $puppy_index + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
						<span class="problem__tab-text"><?php echo wp_kses_post( $puppy_item['question'] ); ?></span>
						<?php printf( $puppy_arrow, 'problem__tab-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG tĩnh. ?>
					</button>
				<?php endforeach; ?>
			</div>

			<div class="problem__panels">
				<?php foreach ( $puppy_items as $puppy_index => $puppy_item ) : ?>
					<?php
					$puppy_has_image = $puppy_problem['showImage'] && ( ! empty( $puppy_item['imageId'] ) || ! empty( $puppy_item['imageUrl'] ) );
					?>
					<div
						class="problem__panel<?php echo $puppy_has_image ? ' problem__panel--has-image' : ''; ?>"
						role="tabpanel"
						id="<?php echo esc_attr( "{$puppy_uid}-panel-{$puppy_index}" ); ?>"
						aria-labelledby="<?php echo esc_attr( "{$puppy_uid}-tab-{$puppy_index}" ); ?>"
						tabindex="0"
						<?php echo 0 === $puppy_index ? '' : 'hidden'; ?>
					>
						<?php if ( $puppy_has_image ) : ?>
							<div class="problem__media">
								<?php
								if ( ! empty( $puppy_item['imageId'] ) && wp_attachment_is_image( $puppy_item['imageId'] ) ) {
									$puppy_img_attrs = array(
										'class'    => 'problem__image',
										'loading'  => 'lazy',
										'decoding' => 'async',
										'sizes'    => $puppy_two_col ? '(min-width: 1024px) 620px, 100vw' : '(min-width: 1024px) 560px, 100vw',
									);
									if ( ! empty( $puppy_item['imageAlt'] ) ) {
										$puppy_img_attrs['alt'] = $puppy_item['imageAlt'];
									}
									echo wp_get_attachment_image( (int) $puppy_item['imageId'], 'large', false, $puppy_img_attrs );
								} else {
									printf(
										'<img class="problem__image" src="%1$s" alt="%2$s" loading="lazy" decoding="async">',
										esc_url( $puppy_item['imageUrl'] ),
										esc_attr( $puppy_item['imageAlt'] ?? '' )
									);
								}
								?>
							</div>
						<?php endif; ?>

						<div class="problem__body">
							<?php if ( $puppy_problem['showBadge'] && ! empty( $puppy_item['badge'] ) ) : ?>
								<span class="badge badge-highlight"><?php echo wp_kses_post( $puppy_item['badge'] ); ?></span>
							<?php endif; ?>

							<?php if ( ! empty( $puppy_item['title'] ) ) : ?>
								<<?php echo esc_html( $puppy_panel_tag ); ?> class="problem__title"><?php echo wp_kses_post( $puppy_item['title'] ); ?></<?php echo esc_html( $puppy_panel_tag ); ?>>
							<?php endif; ?>

							<?php if ( ! empty( $puppy_item['why'] ) ) : ?>
								<div class="problem__section">
									<?php if ( $puppy_problem['whyLabel'] ) : ?>
										<p class="problem__label"><?php echo wp_kses_post( $puppy_problem['whyLabel'] ); ?></p>
									<?php endif; ?>
									<p class="problem__text"><?php echo wp_kses_post( $puppy_item['why'] ); ?></p>
								</div>
							<?php endif; ?>

							<?php if ( ! empty( $puppy_item['todo'] ) ) : ?>
								<div class="problem__section">
									<?php if ( $puppy_problem['todoLabel'] ) : ?>
										<p class="problem__label"><?php echo wp_kses_post( $puppy_problem['todoLabel'] ); ?></p>
									<?php endif; ?>
									<p class="problem__text"><?php echo wp_kses_post( $puppy_item['todo'] ); ?></p>
								</div>
							<?php endif; ?>

							<?php if ( $puppy_problem['showLink'] && ! empty( $puppy_item['linkText'] ) && ! empty( $puppy_item['linkUrl'] ) ) : ?>
								<a
									class="link-cta problem__link"
									href="<?php echo esc_url( $puppy_item['linkUrl'] ); ?>"
									<?php if ( ! empty( $puppy_item['linkNewTab'] ) ) : ?>
										target="_blank" rel="noopener"
									<?php endif; ?>
								><?php echo esc_html( wp_strip_all_tags( $puppy_item['linkText'] ) ); ?><?php printf( $puppy_arrow, 'link-cta__icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG tĩnh. ?></a>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</section>
