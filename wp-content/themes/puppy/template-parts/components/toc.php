<?php
/**
 * Component: Mục lục (Table of contents).
 *
 * Gọi:
 *
 * get_template_part( 'template-parts/components/toc', null, array(
 *     'title'    => 'On This Page (9 Chapters)',
 *     'items'    => array( array( 'id' => 'why', 'text' => 'Why…', 'level' => 2 ), … ),
 *     'numbered' => true,
 *     'id'       => 'post-toc',
 * ) );
 *
 * Mobile: tiêu đề là nút mở / đóng danh sách (data-toc-toggle, aria-expanded); từ lg danh sách luôn hiện.
 * Mục đang đọc được JS gắn aria-current="location". Style: src/css/toc.css; JS: src/js/components/toc.js.
 *
 * @package puppy
 */

$puppy_args = wp_parse_args(
	$args ?? array(),
	array(
		'title'    => '',
		'items'    => array(),
		'numbered' => true,
		'id'       => 'post-toc',
	)
);

$puppy_items = array_values( array_filter( (array) $puppy_args['items'], 'is_array' ) );

if ( ! $puppy_items ) {
	return;
}

$puppy_top     = min( array_column( $puppy_items, 'level' ) );
$puppy_number  = 0;
$puppy_list_id = $puppy_args['id'] . '-list';
$puppy_title   = '' !== trim( (string) $puppy_args['title'] ) ? $puppy_args['title'] : __( 'On This Page', 'puppy' );
?>
<nav class="toc" id="<?php echo esc_attr( $puppy_args['id'] ); ?>" aria-labelledby="<?php echo esc_attr( $puppy_args['id'] ); ?>-title" data-toc>
	<h2 class="toc__title" id="<?php echo esc_attr( $puppy_args['id'] ); ?>-title">
		<button type="button" class="toc__toggle" aria-expanded="false" aria-controls="<?php echo esc_attr( $puppy_list_id ); ?>" data-toc-toggle>
			<span><?php echo esc_html( $puppy_title ); ?></span>
			<svg class="toc__chevron" width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m4 6 4 4 4-4"/></svg>
		</button>
		<span class="toc__heading"><?php echo esc_html( $puppy_title ); ?></span>
	</h2>
	<ol class="toc__list" id="<?php echo esc_attr( $puppy_list_id ); ?>">
		<?php
		foreach ( $puppy_items as $puppy_item ) :
			$puppy_level = (int) $puppy_item['level'];
			$puppy_text  = (string) $puppy_item['text'];
			$puppy_label = '';

			if ( $puppy_level === $puppy_top ) {
				++$puppy_number;
				if ( $puppy_args['numbered'] && ! preg_match( '/^\d+[.)]\s/u', $puppy_text ) ) {
					$puppy_label = $puppy_number . '. ';
				}
			}
			?>
			<li class="toc__item toc__item--depth-<?php echo esc_attr( (string) ( $puppy_level - $puppy_top ) ); ?>">
				<a class="toc__link" href="#<?php echo esc_attr( $puppy_item['id'] ); ?>"><?php echo esc_html( $puppy_label . $puppy_text ); ?></a>
			</li>
		<?php endforeach; ?>
	</ol>
</nav>
