<?php
/**
 * Component: Breadcrumb.
 *
 * Gọi:
 *
 * get_template_part( 'template-parts/components/breadcrumb', null, array(
 *     'items' => array(
 *         array( 'label' => 'Home', 'url' => home_url( '/' ) ),
 *         array( 'label' => 'Housebreaking Guides', 'url' => '…' ),
 *         array( 'label' => 'Puppy Bladder Capacity by Age', 'url' => '' ), // mục cuối = trang hiện tại
 *     ),
 *     'class' => '',
 * ) );
 *
 * Class CSS: src/css/breadcrumb.css.
 *
 * @package puppy
 */

$puppy_args = wp_parse_args(
	$args ?? array(),
	array(
		'items' => array(),
		'class' => '',
	)
);

$puppy_items = array_values(
	array_filter(
		(array) $puppy_args['items'],
		static function ( $item ) {
			return isset( $item['label'] ) && '' !== trim( (string) $item['label'] );
		}
	)
);

if ( ! $puppy_items ) {
	return;
}

$puppy_last = count( $puppy_items ) - 1;
?>
<nav class="<?php echo esc_attr( trim( 'breadcrumb ' . $puppy_args['class'] ) ); ?>" aria-label="<?php esc_attr_e( 'Breadcrumb', 'puppy' ); ?>">
	<ol class="breadcrumb__list">
		<?php foreach ( $puppy_items as $puppy_index => $puppy_item ) : ?>
			<li class="breadcrumb__item">
				<?php if ( $puppy_index === $puppy_last ) : ?>
					<span class="breadcrumb__current" aria-current="page"><?php echo esc_html( $puppy_item['label'] ); ?></span>
				<?php elseif ( ! empty( $puppy_item['url'] ) && ! is_wp_error( $puppy_item['url'] ) ) : ?>
					<a class="breadcrumb__link" href="<?php echo esc_url( $puppy_item['url'] ); ?>"><?php echo esc_html( $puppy_item['label'] ); ?></a>
				<?php else : ?>
					<span class="breadcrumb__link"><?php echo esc_html( $puppy_item['label'] ); ?></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
</nav>
