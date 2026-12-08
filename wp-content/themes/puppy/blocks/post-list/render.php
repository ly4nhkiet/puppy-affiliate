<?php
/**
 * Render block puppy/post-list (frontend).
 *
 * Kiểu `featured` (mặc định): bài đầu tiên = bài nổi bật (ảnh đại diện + chuyên mục + thời gian đọc + tiêu đề
 * + excerpt + CTA link cố định), các bài còn lại xếp cột bên phải.
 * Kiểu `grid`: mọi bài là thẻ (ảnh + meta + tiêu đề + excerpt), 2–4 cột (`columns`) có đường chia dọc —
 * dùng cho "Continue Reading…" (bài liên quan, inc/post-related.php). Mọi nội dung lấy động từ bài viết lúc render:
 * - chuyên mục: chuyên mục đầu tiên (get_the_category), bỏ qua chuyên mục mặc định (Uncategorized);
 *   bài chỉ thuộc chuyên mục mặc định thì không hiện nhãn chuyên mục,
 * - thời gian đọc: ACF field `min_read` (puppy_get_min_read(), inc/post-meta.php),
 * - mô tả: Excerpt (`post_excerpt`), CSS cắt 3 dòng.
 * Markup phải khớp với phần preview trong index.js.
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
		'layout'            => 'featured',
		'columns'           => 3,
		'source'            => 'latest',
		'categoryId'        => 0,
		'postsToShow'       => 4,
		'postIds'           => array(),
		'showCategory'      => true,
		'showReadTime'      => true,
		'showExcerpt'       => true,
		'showFeaturedImage' => true,
		'showFeaturedLink'  => true,
		'featuredLinkText'  => '',
		'titleLevel'        => 3,
	)
);

$puppy_query_args = array(
	'post_type'           => 'post',
	'post_status'         => 'publish',
	'no_found_rows'       => true,
	'ignore_sticky_posts' => true,
);

if ( 'manual' === $puppy_list['source'] ) {
	$puppy_ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $puppy_list['postIds'] ) ) ) );

	if ( ! $puppy_ids ) {
		return;
	}

	$puppy_query_args['post__in']       = $puppy_ids;
	$puppy_query_args['orderby']        = 'post__in';
	$puppy_query_args['posts_per_page'] = count( $puppy_ids );
} else {
	$puppy_query_args['posts_per_page'] = max( 1, min( 12, (int) $puppy_list['postsToShow'] ) );

	if ( absint( $puppy_list['categoryId'] ) ) {
		$puppy_query_args['cat'] = absint( $puppy_list['categoryId'] );
	}

	// Không lặp lại bài đang xem.
	if ( is_singular( 'post' ) ) {
		$puppy_query_args['post__not_in'] = array( get_queried_object_id() );
	}
}

$puppy_query = new WP_Query( $puppy_query_args );

if ( ! $puppy_query->have_posts() ) {
	return;
}

if ( $puppy_list['showFeaturedImage'] ) {
	update_post_thumbnail_cache( $puppy_query );
}

$puppy_title_tag = in_array( (int) $puppy_list['titleLevel'], array( 2, 3, 4 ), true ) ? 'h' . (int) $puppy_list['titleLevel'] : 'h3';
$puppy_link_text = trim( wp_strip_all_tags( (string) $puppy_list['featuredLinkText'] ) );
$puppy_posts     = $puppy_query->posts;
$puppy_featured  = array_shift( $puppy_posts );

/**
 * Meta (chuyên mục + thời gian đọc), tiêu đề, excerpt của một bài.
 *
 * @param WP_Post $post      Bài viết.
 * @param array   $settings  Attributes của block.
 * @param string  $title_tag Thẻ tiêu đề.
 */
$puppy_render_text = static function ( $post, $settings, $title_tag ) {
	$url      = get_permalink( $post );
	$category = '';
	$read     = $settings['showReadTime'] ? puppy_get_min_read( $post ) : '';
	$excerpt  = $settings['showExcerpt'] && ! post_password_required( $post ) ? trim( (string) $post->post_excerpt ) : '';

	if ( $settings['showCategory'] ) {
		$default_cat = (int) get_option( 'default_category' );
		$terms       = array_values(
			array_filter(
				get_the_category( $post->ID ),
				static fn( $term ) => (int) $term->term_id !== $default_cat
			)
		);
		$category    = $terms ? $terms[0]->name : '';
	}

	if ( '' !== $category || '' !== $read ) :
		?>
		<p class="post-list__meta">
			<?php if ( '' !== $category ) : ?>
				<span class="post-list__cat"><?php echo esc_html( $category ); ?></span>
			<?php endif; ?>
			<?php if ( '' !== $read ) : ?>
				<span class="post-list__read"><?php echo esc_html( $read ); ?></span>
			<?php endif; ?>
		</p>
		<?php
	endif;
	?>
	<<?php echo esc_html( $title_tag ); ?> class="post-list__title">
		<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a>
	</<?php echo esc_html( $title_tag ); ?>>
	<?php if ( '' !== $excerpt ) : ?>
		<p class="post-list__excerpt"><?php echo esc_html( wp_strip_all_tags( $excerpt ) ); ?></p>
	<?php endif; ?>
	<?php
};

// ---------- Kiểu lưới ----------
if ( 'grid' === $puppy_list['layout'] ) {
	$puppy_columns = in_array( (int) $puppy_list['columns'], array( 2, 3, 4 ), true ) ? (int) $puppy_list['columns'] : 3;
	$puppy_wrapper = get_block_wrapper_attributes(
		array(
			'class' => 'block-section post-list post-list--grid post-list--cols-' . $puppy_columns,
			'style' => puppy_block_section_style( $puppy_list ),
		)
	);
	?>
	<section <?php echo $puppy_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() đã escape. ?>>
		<div class="site-container">
			<div class="post-list__cards-wrap">
				<ul class="post-list__cards">
					<?php foreach ( $puppy_query->posts as $puppy_post ) : ?>
						<li class="post-list__card">
							<article>
								<?php if ( $puppy_list['showFeaturedImage'] && has_post_thumbnail( $puppy_post ) ) : ?>
									<a class="post-list__media" href="<?php echo esc_url( get_permalink( $puppy_post ) ); ?>" tabindex="-1" aria-hidden="true">
										<?php
										echo get_the_post_thumbnail( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_the_post_thumbnail() đã escape.
											$puppy_post,
											'medium_large',
											array(
												'class'   => 'post-list__img',
												'loading' => 'lazy',
												'sizes'   => '(min-width: 1024px) 360px, (min-width: 768px) 50vw, 100vw',
											)
										);
										?>
									</a>
								<?php endif; ?>
								<?php $puppy_render_text( $puppy_post, $puppy_list, $puppy_title_tag ); ?>
							</article>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>
	</section>
	<?php
	return;
}

$puppy_image = '';
if ( $puppy_list['showFeaturedImage'] && has_post_thumbnail( $puppy_featured ) ) {
	$puppy_image = get_the_post_thumbnail(
		$puppy_featured,
		'large',
		array(
			'class'   => 'post-list__img',
			'loading' => 'lazy',
			'sizes'   => '(min-width: 1024px) 560px, 100vw',
		)
	);
}

$puppy_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'block-section post-list' . ( $puppy_posts ? '' : ' post-list--single' ),
		'style' => puppy_block_section_style( $puppy_list ),
	)
);
?>
<section <?php echo $puppy_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() đã escape. ?>>
	<div class="site-container">
		<div class="post-list__grid">
			<article class="post-list__featured">
				<?php if ( $puppy_image ) : ?>
					<a class="post-list__media" href="<?php echo esc_url( get_permalink( $puppy_featured ) ); ?>" tabindex="-1" aria-hidden="true">
						<?php echo $puppy_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_the_post_thumbnail() đã escape. ?>
					</a>
				<?php endif; ?>

				<?php $puppy_render_text( $puppy_featured, $puppy_list, $puppy_title_tag ); ?>

				<?php if ( $puppy_list['showFeaturedLink'] && '' !== $puppy_link_text ) : ?>
					<a
						class="link-cta post-list__link"
						href="<?php echo esc_url( get_permalink( $puppy_featured ) ); ?>"
						aria-label="<?php echo esc_attr( sprintf( /* translators: 1: link text, 2: post title. */ __( '%1$s: %2$s', 'puppy' ), $puppy_link_text, wp_strip_all_tags( get_the_title( $puppy_featured ) ) ) ); ?>"
					><?php echo esc_html( $puppy_link_text ); ?><svg class="link-cta__icon" width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 8h10M9 4l4 4-4 4"/></svg></a>
				<?php endif; ?>
			</article>

			<?php if ( $puppy_posts ) : ?>
				<ul class="post-list__side">
					<?php foreach ( $puppy_posts as $puppy_post ) : ?>
						<li class="post-list__item">
							<article>
								<?php $puppy_render_text( $puppy_post, $puppy_list, $puppy_title_tag ); ?>
							</article>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</div>
</section>
