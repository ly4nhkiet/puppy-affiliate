<?php
/**
 * "New Puppy? Read in This Order" — cột phải trang chuyên mục.
 *
 * Dữ liệu: puppy_get_hub_reading_order_args() (field `reading_order` của chuyên mục).
 *
 * @package puppy
 */

$puppy_args = wp_parse_args(
	$args ?? array(),
	array(
		'title'       => '',
		'description' => '',
		'items'       => array(),
	)
);

if ( ! $puppy_args['items'] ) {
	return;
}
?>
<section class="reading-order"<?php echo '' !== $puppy_args['title'] ? ' aria-labelledby="reading-order-title"' : ''; ?>>
	<?php if ( '' !== $puppy_args['title'] ) : ?>
		<h2 class="reading-order__title" id="reading-order-title"><?php echo esc_html( $puppy_args['title'] ); ?></h2>
	<?php endif; ?>
	<?php if ( '' !== $puppy_args['description'] ) : ?>
		<p class="reading-order__text"><?php echo esc_html( $puppy_args['description'] ); ?></p>
	<?php endif; ?>

	<ol class="reading-order__list">
		<?php foreach ( $puppy_args['items'] as $puppy_index => $puppy_item ) : ?>
			<li class="reading-order__item">
				<span class="reading-order__number" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $puppy_index + 1 ) ); ?></span>
				<span class="reading-order__body">
					<a class="reading-order__link" href="<?php echo esc_url( $puppy_item['url'] ); ?>"><?php echo esc_html( $puppy_item['title'] ); ?></a>
					<?php if ( '' !== $puppy_item['meta'] ) : ?>
						<span class="reading-order__meta"><?php echo esc_html( $puppy_item['meta'] ); ?></span>
					<?php endif; ?>
				</span>
			</li>
		<?php endforeach; ?>
	</ol>
</section>
