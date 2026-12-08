<?php
/**
 * Component: Phân trang (Previous 1 2 3 Next).
 *
 * Gọi:
 *
 * get_template_part( 'template-parts/components/pagination', null, array(
 *     'current' => 1,                    // trang hiện tại
 *     'total'   => 3,                    // tổng số trang; < 2 thì chỉ in summary (nếu có)
 *     'summary' => 'Page 1 of 3 • 14 guides', // chữ bên trái, rỗng = ẩn
 *     'label'   => 'Pagination',         // aria-label của <nav>
 *     'class'   => '',
 * ) );
 *
 * Link sinh bằng paginate_links() theo URL hiện tại. Previous / Next ở trang đầu / cuối
 * hiện dạng mờ (aria-disabled). Class CSS: src/css/pagination.css.
 *
 * @package puppy
 */

$puppy_args = wp_parse_args(
	$args ?? array(),
	array(
		'current' => 1,
		'total'   => 1,
		'summary' => '',
		'label'   => __( 'Pagination', 'puppy' ),
		'class'   => '',
	)
);

$puppy_current = max( 1, (int) $puppy_args['current'] );
$puppy_total   = max( 1, (int) $puppy_args['total'] );
$puppy_summary = trim( (string) $puppy_args['summary'] );

if ( $puppy_total < 2 && '' === $puppy_summary ) {
	return;
}

$puppy_links = array();
if ( $puppy_total > 1 ) {
	$puppy_links = (array) paginate_links(
		array(
			'current'   => $puppy_current,
			'total'     => $puppy_total,
			'type'      => 'array',
			'mid_size'  => 1,
			'end_size'  => 1,
			'prev_next' => false,
		)
	);
}
?>
<div class="<?php echo esc_attr( trim( 'pagination ' . $puppy_args['class'] ) ); ?>">
	<?php if ( '' !== $puppy_summary ) : ?>
		<p class="pagination__summary"><?php echo esc_html( $puppy_summary ); ?></p>
	<?php endif; ?>

	<?php if ( $puppy_links ) : ?>
		<nav class="pagination__nav" aria-label="<?php echo esc_attr( $puppy_args['label'] ); ?>">
			<?php if ( $puppy_current > 1 ) : ?>
				<a class="pagination__item pagination__item--prev" href="<?php echo esc_url( get_pagenum_link( $puppy_current - 1 ) ); ?>" rel="prev"><?php esc_html_e( 'Previous', 'puppy' ); ?></a>
			<?php else : ?>
				<span class="pagination__item pagination__item--prev" aria-disabled="true"><?php esc_html_e( 'Previous', 'puppy' ); ?></span>
			<?php endif; ?>

			<?php
			foreach ( $puppy_links as $puppy_link ) {
				// paginate_links() trả HTML đã escape; chỉ đổi class sang class của component.
				echo str_replace( 'class="page-numbers', 'class="pagination__item page-numbers', $puppy_link ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			?>

			<?php if ( $puppy_current < $puppy_total ) : ?>
				<a class="pagination__item pagination__item--next" href="<?php echo esc_url( get_pagenum_link( $puppy_current + 1 ) ); ?>" rel="next"><?php esc_html_e( 'Next', 'puppy' ); ?></a>
			<?php else : ?>
				<span class="pagination__item pagination__item--next" aria-disabled="true"><?php esc_html_e( 'Next', 'puppy' ); ?></span>
			<?php endif; ?>
		</nav>
	<?php endif; ?>
</div>
