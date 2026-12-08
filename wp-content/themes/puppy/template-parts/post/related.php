<?php
/**
 * Section "Continue Reading in …" cuối bài viết — nền paper-stone tràn màn hình.
 *
 * Nhận $args từ puppy_get_related_args() (inc/post-related.php): title, description, link_text, link_url,
 * post_ids. Tiêu đề dùng component section-header.php; thẻ bài = block puppy/post-list kiểu lưới.
 * Style: src/css/post-related.css.
 *
 * @package puppy
 */

$puppy_args = wp_parse_args(
	$args ?? array(),
	array(
		'post_id'     => 0,
		'title'       => '',
		'description' => '',
		'link_text'   => '',
		'link_url'    => '',
		'post_ids'    => array(),
	)
);

if ( ! $puppy_args['post_ids'] ) {
	return;
}
?>
<section class="post-related" aria-label="<?php echo esc_attr( wp_strip_all_tags( $puppy_args['title'] ) ); ?>">
	<div class="site-container">
		<?php
		get_template_part(
			'template-parts/components/section-header',
			null,
			array(
				'heading'     => esc_html( $puppy_args['title'] ),
				'description' => esc_html( $puppy_args['description'] ),
				'level'       => 2,
				'link_text'   => $puppy_args['link_text'],
				'link_url'    => $puppy_args['link_url'],
				'class'       => 'post-related__header',
			)
		);

		echo render_block( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render.php của block đã escape.
			array(
				'blockName'    => 'puppy/post-list',
				'attrs'        => array(
					'layout'          => 'grid',
					'columns'         => 3,
					'source'          => 'manual',
					'postIds'         => array_map( 'absint', (array) $puppy_args['post_ids'] ),
					'paddingTop'      => 0,
					'paddingBottom'   => 0,
					'backgroundColor' => 'transparent',
					'titleLevel'      => 3,
				),
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);
		?>
	</div>
</section>
