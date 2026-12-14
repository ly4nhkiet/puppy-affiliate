<?php
/**
 * Render block puppy/author-list (frontend + preview ServerSideRender trong editor).
 *
 * Tác giả = User có bài (post) đã xuất bản — trang tác giả của User chưa có bài là 404 nên không liệt kê.
 * Nguồn: mọi tác giả (sắp theo số bài / tên, giới hạn `number`, 0 = tất cả) hoặc chọn thủ công `userIds`.
 * Mỗi thẻ: component template-parts/components/author-card.php, dữ liệu puppy_get_author_card_args() (inc/author.php).
 * Style: src/css/blocks/author-list.css.
 *
 * @package puppy
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (không dùng).
 * @var WP_Block $block      Block instance.
 */

$puppy_list = wp_parse_args(
	$attributes,
	array(
		'source'       => 'all',
		'userIds'      => array(),
		'orderBy'      => 'posts',
		'number'       => 0,
		'columns'      => 2,
		'showHeadline' => true,
		'showBio'      => true,
		'showCount'    => true,
		'showLink'     => true,
		'linkText'     => '',
		'nameLevel'    => 3,
	)
);

$puppy_manual = 'manual' === $puppy_list['source'];
$puppy_ids    = $puppy_manual ? array_filter( array_map( 'absint', (array) $puppy_list['userIds'] ) ) : array();

$puppy_authors = ( $puppy_manual && ! $puppy_ids )
	? array()
	: puppy_get_authors(
		array(
			'include' => $puppy_ids,
			'orderby' => $puppy_list['orderBy'],
			'number'  => $puppy_manual ? 0 : max( 0, min( 48, (int) $puppy_list['number'] ) ),
		)
	);

if ( ! $puppy_authors ) {
	// Chỉ báo trong editor (ServerSideRender), frontend không in gì.
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		echo '<p class="notice notice--amber notice--bar">' . esc_html__( 'Chưa có tác giả nào có bài đã xuất bản (hoặc chưa chọn tác giả).', 'puppy' ) . '</p>';
	}
	return;
}

$puppy_columns = in_array( (int) $puppy_list['columns'], array( 1, 2, 3 ), true ) ? (int) $puppy_list['columns'] : 2;
$puppy_card    = array(
	'show_headline' => (bool) $puppy_list['showHeadline'],
	'show_bio'      => (bool) $puppy_list['showBio'],
	'show_count'    => (bool) $puppy_list['showCount'],
	'link_text'     => $puppy_list['showLink'] ? trim( wp_strip_all_tags( (string) $puppy_list['linkText'] ) ) : '',
	'heading_tag'   => 'h' . ( in_array( (int) $puppy_list['nameLevel'], array( 2, 3, 4 ), true ) ? (int) $puppy_list['nameLevel'] : 3 ),
);

$puppy_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'block-section author-list author-list--cols-' . $puppy_columns,
		'style' => puppy_block_section_style( $puppy_list ),
	)
);
?>
<section <?php echo $puppy_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() đã escape. ?>>
	<div class="site-container">
		<ul class="author-list__items">
			<?php foreach ( $puppy_authors as $puppy_author ) : ?>
				<li class="author-list__item">
					<?php get_template_part( 'template-parts/components/author-card', null, puppy_get_author_card_args( $puppy_author, $puppy_card ) ); ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
