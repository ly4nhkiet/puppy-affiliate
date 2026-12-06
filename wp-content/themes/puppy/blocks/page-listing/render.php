<?php
/**
 * Render block puppy/page-listing (frontend).
 *
 * Mỗi mục tham chiếu một Page có sẵn qua `pageId`. Tiêu đề, excerpt, ảnh đại diện, permalink
 * luôn lấy động từ Page lúc render (không lưu trong attributes). Mục không có Page hợp lệ
 * (chưa chọn, đã xóa, chưa xuất bản) bị bỏ qua, không tạo link sai.
 * Markup phải khớp với phần preview trong index.js.
 *
 * @package puppy
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (không dùng).
 * @var WP_Block $block      Block instance.
 */

$puppy_listing = wp_parse_args(
	$attributes,
	array(
		'titleLevel'    => 3,
		'idealForLabel' => '',
		'formatLabel'   => '',
		'items'         => array(),
	)
);

$puppy_items = array_values(
	array_filter(
		(array) $puppy_listing['items'],
		static function ( $item ) {
			return is_array( $item ) && absint( $item['pageId'] ?? 0 ) > 0;
		}
	)
);

if ( ! $puppy_items ) {
	return;
}

// Một truy vấn cho tất cả Page (kèm cache meta + ảnh đại diện), không truy vấn từng mục.
$puppy_page_ids = array_values( array_unique( array_map( static fn( $item ) => absint( $item['pageId'] ), $puppy_items ) ) );
$puppy_query    = new WP_Query(
	array(
		'post_type'              => 'page',
		'post_status'            => 'publish',
		'post__in'               => $puppy_page_ids,
		'orderby'                => 'post__in',
		'posts_per_page'         => count( $puppy_page_ids ),
		'no_found_rows'          => true,
		'ignore_sticky_posts'    => true,
		'update_post_term_cache' => false,
	)
);
update_post_thumbnail_cache( $puppy_query );

$puppy_pages = array();
foreach ( $puppy_query->posts as $puppy_page ) {
	$puppy_pages[ $puppy_page->ID ] = $puppy_page;
}

// Ảnh override: nạp cache một lần.
$puppy_override_ids = array_filter( array_map( static fn( $item ) => absint( $item['imageOverrideId'] ?? 0 ), $puppy_items ) );
if ( $puppy_override_ids ) {
	_prime_post_caches( array_values( array_unique( $puppy_override_ids ) ), false, true );
}

$puppy_title_tag = in_array( (int) $puppy_listing['titleLevel'], array( 2, 3, 4 ), true ) ? 'h' . (int) $puppy_listing['titleLevel'] : 'h3';
$puppy_ideal_lbl = '' !== trim( (string) $puppy_listing['idealForLabel'] ) ? $puppy_listing['idealForLabel'] : __( 'Ideal for:', 'puppy' );
$puppy_format_lb = '' !== trim( (string) $puppy_listing['formatLabel'] ) ? $puppy_listing['formatLabel'] : __( 'Format:', 'puppy' );

$puppy_has_text = static function ( $value ) {
	return '' !== trim( wp_strip_all_tags( (string) $value ) );
};

ob_start();

foreach ( $puppy_items as $puppy_item ) :
	$puppy_page = $puppy_pages[ absint( $puppy_item['pageId'] ) ] ?? null;

	if ( ! $puppy_page ) {
		continue;
	}

	$puppy_url     = get_permalink( $puppy_page );
	$puppy_title   = get_the_title( $puppy_page );
	$puppy_excerpt = post_password_required( $puppy_page ) ? '' : trim( (string) $puppy_page->post_excerpt );

	$puppy_image_id = absint( $puppy_item['imageOverrideId'] ?? 0 );
	if ( ! $puppy_image_id || ! wp_attachment_is_image( $puppy_image_id ) ) {
		$puppy_image_id = (int) get_post_thumbnail_id( $puppy_page );
	}
	$puppy_image = $puppy_image_id
		? wp_get_attachment_image(
			$puppy_image_id,
			'medium_large',
			false,
			array(
				'class'   => 'page-listing__img',
				'loading' => 'lazy',
				'sizes'   => '(min-width: 1024px) 300px, (min-width: 768px) 11rem, 100vw',
			)
		)
		: '';

	$puppy_read_label = trim( (string) ( $puppy_item['readButtonLabel'] ?? '' ) );
	$puppy_read_label = '' !== $puppy_read_label ? $puppy_read_label : __( 'Read Full Review', 'puppy' );
	$puppy_ext_url    = esc_url_raw( (string) ( $puppy_item['externalUrl'] ?? '' ) );
	$puppy_ext_label  = trim( (string) ( $puppy_item['externalButtonLabel'] ?? '' ) );
	$puppy_ext_label  = '' !== $puppy_ext_label ? $puppy_ext_label : __( 'Visit Course Site', 'puppy' );
	?>
	<li class="page-listing__item">
		<a class="page-listing__media" href="<?php echo esc_url( $puppy_url ); ?>" tabindex="-1" aria-hidden="true">
			<?php if ( $puppy_image ) : ?>
				<?php echo $puppy_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() đã escape. ?>
			<?php else : ?>
				<span class="page-listing__placeholder">
					<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" focusable="false"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/></svg>
				</span>
			<?php endif; ?>
		</a>

		<div class="page-listing__body">
			<?php if ( $puppy_has_text( $puppy_item['badge'] ?? '' ) ) : ?>
				<?php
				get_template_part(
					'template-parts/components/badge',
					null,
					array(
						'text'  => $puppy_item['badge'],
						'class' => 'page-listing__badge',
					)
				);
				?>
			<?php endif; ?>

			<<?php echo esc_html( $puppy_title_tag ); ?> class="page-listing__title">
				<a href="<?php echo esc_url( $puppy_url ); ?>"><?php echo esc_html( $puppy_title ); ?></a>
			</<?php echo esc_html( $puppy_title_tag ); ?>>

			<?php if ( '' !== $puppy_excerpt ) : ?>
				<p class="page-listing__excerpt"><?php echo wp_kses_post( $puppy_excerpt ); ?></p>
			<?php endif; ?>

			<?php if ( $puppy_has_text( $puppy_item['idealFor'] ?? '' ) || $puppy_has_text( $puppy_item['format'] ?? '' ) ) : ?>
				<dl class="page-listing__meta">
					<?php if ( $puppy_has_text( $puppy_item['idealFor'] ?? '' ) ) : ?>
						<div class="page-listing__meta-row">
							<dt><?php echo esc_html( $puppy_ideal_lbl ); ?></dt>
							<dd><?php echo wp_kses_post( $puppy_item['idealFor'] ); ?></dd>
						</div>
					<?php endif; ?>
					<?php if ( $puppy_has_text( $puppy_item['format'] ?? '' ) ) : ?>
						<div class="page-listing__meta-row">
							<dt><?php echo esc_html( $puppy_format_lb ); ?></dt>
							<dd><?php echo wp_kses_post( $puppy_item['format'] ); ?></dd>
						</div>
					<?php endif; ?>
				</dl>
			<?php endif; ?>
		</div>

		<div class="page-listing__cta">
			<?php if ( $puppy_has_text( $puppy_item['partnerLabel'] ?? '' ) ) : ?>
				<p class="page-listing__partner"><?php echo wp_kses_post( $puppy_item['partnerLabel'] ); ?></p>
			<?php endif; ?>

			<div class="page-listing__buttons">
				<?php
				get_template_part(
					'template-parts/components/button',
					null,
					array(
						'text'       => $puppy_read_label,
						'url'        => $puppy_url,
						'variant'    => 'primary',
						'size'       => 'sm',
						'class'      => 'page-listing__btn',
						/* translators: 1: button label, 2: page title. */
						'aria_label' => sprintf( __( '%1$s: %2$s', 'puppy' ), $puppy_read_label, wp_strip_all_tags( $puppy_title ) ),
					)
				);

				if ( $puppy_ext_url ) {
					get_template_part(
						'template-parts/components/button',
						null,
						array(
							'text'       => $puppy_ext_label,
							'url'        => $puppy_ext_url,
							'variant'    => 'secondary',
							'size'       => 'sm',
							'class'      => 'page-listing__btn',
							'new_tab'    => ! empty( $puppy_item['openInNewTab'] ),
							'rel'        => ! empty( $puppy_item['sponsored'] ) ? 'sponsored' : '',
							'aria_label' => ! empty( $puppy_item['openInNewTab'] )
								/* translators: 1: button label, 2: page title. */
								? sprintf( __( '%1$s: %2$s (opens in a new tab)', 'puppy' ), $puppy_ext_label, wp_strip_all_tags( $puppy_title ) )
								/* translators: 1: button label, 2: page title. */
								: sprintf( __( '%1$s: %2$s', 'puppy' ), $puppy_ext_label, wp_strip_all_tags( $puppy_title ) ),
						)
					);
				}
				?>
			</div>
		</div>
	</li>
	<?php
endforeach;

$puppy_list = trim( (string) ob_get_clean() );

if ( '' === $puppy_list ) {
	return;
}

$puppy_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'block-section page-listing',
		'style' => puppy_block_section_style( $puppy_listing, 'paper-white' ),
	)
);
?>
<section <?php echo $puppy_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() đã escape. ?>>
	<div class="site-container">
		<ul class="page-listing__list">
			<?php echo $puppy_list; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- từng phần đã escape ở trên. ?>
		</ul>
	</div>
</section>
