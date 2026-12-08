<?php
/**
 * Render block puppy/testimonials (frontend).
 *
 * <div class="testimonials testimonials--cols-2">
 *   <figure class="testimonial">
 *     <figcaption class="testimonial__person">[img.testimonial__avatar]<span class="testimonial__name">…</span><span class="testimonial__meta">…</span></figcaption>
 *     <blockquote class="testimonial__quote"><p>…</p></blockquote>
 *   </figure>
 * </div>
 * Dấu ngoặc kép “ ” do CSS thêm. Thẻ thiếu trích dẫn không render.
 * Markup phải khớp phần preview trong index.js. Style: src/css/blocks/testimonials.css.
 *
 * @package puppy
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (không dùng).
 * @var WP_Block $block      Block instance.
 */

$puppy_tm = wp_parse_args(
	$attributes,
	array(
		'columns'   => 2,
		'showImage' => true,
		'showMeta'  => true,
		'items'     => array(),
	)
);

$puppy_items = array_values(
	array_filter(
		(array) $puppy_tm['items'],
		static function ( $item ) {
			return is_array( $item ) && '' !== trim( wp_strip_all_tags( (string) ( $item['quote'] ?? '' ) ) );
		}
	)
);

if ( ! $puppy_items ) {
	return;
}

$puppy_cols = in_array( (int) $puppy_tm['columns'], array( 1, 2, 3 ), true ) ? (int) $puppy_tm['columns'] : 2;
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'testimonials testimonials--cols-' . $puppy_cols ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() đã escape. ?>>
	<?php foreach ( $puppy_items as $puppy_item ) : ?>
		<?php
		$puppy_image = $puppy_tm['showImage'] ? puppy_block_item_image( $puppy_item, 'testimonial__avatar', '3rem', 'thumbnail' ) : '';
		$puppy_name  = trim( (string) ( $puppy_item['name'] ?? '' ) );
		$puppy_meta  = $puppy_tm['showMeta'] ? trim( (string) ( $puppy_item['meta'] ?? '' ) ) : '';
		?>
		<figure class="testimonial">
			<?php if ( $puppy_image || '' !== wp_strip_all_tags( $puppy_name . $puppy_meta ) ) : ?>
				<figcaption class="testimonial__person">
					<?php echo $puppy_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- puppy_block_item_image() đã escape. ?>
					<span class="testimonial__who">
						<?php if ( '' !== wp_strip_all_tags( $puppy_name ) ) : ?>
							<span class="testimonial__name"><?php echo wp_kses_post( $puppy_name ); ?></span>
						<?php endif; ?>
						<?php if ( '' !== wp_strip_all_tags( $puppy_meta ) ) : ?>
							<span class="testimonial__meta"><?php echo wp_kses_post( $puppy_meta ); ?></span>
						<?php endif; ?>
					</span>
				</figcaption>
			<?php endif; ?>
			<blockquote class="testimonial__quote">
				<p><?php echo wp_kses_post( $puppy_item['quote'] ); ?></p>
			</blockquote>
		</figure>
	<?php endforeach; ?>
</div>
