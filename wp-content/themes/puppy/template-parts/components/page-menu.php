<?php
/**
 * Component: Page menu — menu điều hướng giữa các trang (block puppy/page-menu).
 *
 * Desktop (md+): danh sách dọc, mục hiện tại nền paper-stone chữ brand-green.
 * Mobile: hàng tab cuộn ngang, mục hiện tại gạch chân brand-green (JS src/js/components/page-menu.js
 * cuộn mục hiện tại vào tầm nhìn).
 *
 * Gọi:
 *
 * get_template_part( 'template-parts/components/page-menu', null, array(
 *     'label'  => 'Information Pages', // trống = không hiện nhãn (aria-label mặc định "Pages")
 *     'items'  => array(
 *         array( 'label' => 'About Us', 'url' => '…', 'current' => true, 'new_tab' => false ),
 *     ),
 *     'id'     => 'page-menu-1',
 *     'class'  => '',
 * ) );
 *
 * Class CSS: src/css/blocks/page-menu.css.
 *
 * @package puppy
 */

$puppy_args = wp_parse_args(
	$args ?? array(),
	array(
		'label'  => '',
		'items'  => array(),
		'id'     => '',
		'class'  => '',
	)
);

$puppy_items = array_values(
	array_filter(
		(array) $puppy_args['items'],
		static function ( $item ) {
			return isset( $item['label'], $item['url'] ) && '' !== trim( (string) $item['label'] ) && '' !== (string) $item['url'];
		}
	)
);

if ( ! $puppy_items ) {
	return;
}

$puppy_label    = trim( (string) $puppy_args['label'] );
$puppy_label_id = '' !== $puppy_label && '' !== $puppy_args['id'] ? $puppy_args['id'] . '-label' : '';
$puppy_classes  = trim( 'page-menu ' . $puppy_args['class'] );
?>
<nav class="<?php echo esc_attr( $puppy_classes ); ?>" data-page-menu
	<?php if ( $puppy_label_id ) : ?>
		aria-labelledby="<?php echo esc_attr( $puppy_label_id ); ?>"
	<?php else : ?>
		aria-label="<?php echo esc_attr( '' !== $puppy_label ? $puppy_label : __( 'Pages', 'puppy' ) ); ?>"
	<?php endif; ?>
>
	<?php if ( '' !== $puppy_label ) : ?>
		<p class="page-menu__label"<?php echo $puppy_label_id ? ' id="' . esc_attr( $puppy_label_id ) . '"' : ''; ?>><?php echo esc_html( $puppy_label ); ?></p>
	<?php endif; ?>
	<ul class="page-menu__list">
		<?php foreach ( $puppy_items as $puppy_item ) : ?>
			<li class="page-menu__item">
				<a class="page-menu__link" href="<?php echo esc_url( $puppy_item['url'] ); ?>"
					<?php echo ! empty( $puppy_item['current'] ) ? ' aria-current="page"' : ''; ?>
					<?php echo ! empty( $puppy_item['new_tab'] ) ? ' target="_blank" rel="noopener"' : ''; ?>
				><?php echo esc_html( $puppy_item['label'] ); ?></a>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>
