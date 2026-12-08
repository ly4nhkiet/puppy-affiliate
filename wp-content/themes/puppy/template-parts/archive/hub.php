<?php
/**
 * Giao diện chung của trang hub (home.php — Posts page "Housebreaking Guides") và trang chuyên mục
 * (category.php). Dữ liệu: inc/archive-hub.php; style: src/css/archive-hub.css.
 *
 * Header (breadcrumb, H1, mô tả, ô số liệu, tab chuyên mục) → bài nổi bật (trang 1)
 * → danh sách bài + phân trang | cột phải (Read in This Order + widget area "Sidebar chuyên mục")
 * → Explore Related Hubs → CTA (Synced Pattern). Không gọi get_header() / get_footer().
 *
 * $args['context']: WP_Post (trang hub) | WP_Term (chuyên mục).
 *
 * @package puppy
 */

$puppy_context = $args['context'] ?? null;

if ( ! $puppy_context instanceof WP_Post && ! $puppy_context instanceof WP_Term ) {
	return;
}

global $wp_query;

$puppy_paged    = max( 1, (int) get_query_var( 'paged' ) );
$puppy_per_page = max( 1, (int) $wp_query->get( 'posts_per_page' ) );
$puppy_total    = (int) $wp_query->found_posts;
$puppy_featured = puppy_get_hub_featured_args( $puppy_context, $puppy_paged );
$puppy_order    = puppy_get_hub_reading_order_args( $puppy_context );
// Widget cột phải: "Sidebar chuyên mục"; chưa có widget thì dùng chung "Sidebar bài viết".
$puppy_widgets  = is_active_sidebar( 'sidebar-archive' ) ? 'sidebar-archive' : ( is_active_sidebar( 'sidebar-post' ) ? 'sidebar-post' : '' );
$puppy_has_side = $puppy_order || '' !== $puppy_widgets;


get_template_part( 'template-parts/archive/hub-header', null, puppy_get_hub_header_args( $puppy_context ) );
?>

	<main id="primary" class="site-main hub-main">
		<?php
		if ( $puppy_featured ) {
			get_template_part( 'template-parts/archive/hub-featured', null, $puppy_featured );
		}
		?>

		<div class="site-container">
			<div class="hub-body<?php echo $puppy_has_side ? ' hub-body--has-aside' : ''; ?>">
				<section class="hub-list" aria-labelledby="hub-list-title">
					<div class="hub-list__header">
						<h2 class="hub-list__title" id="hub-list-title"><?php echo esc_html( puppy_get_hub_list_title( $puppy_context ) ); ?></h2>
						<?php if ( $puppy_total ) : ?>
							<p class="hub-list__count">
								<?php
								printf(
									/* translators: 1: số thứ tự bài đầu, 2: số thứ tự bài cuối, 3: tổng số bài. */
									esc_html__( 'Showing %1$s–%2$s of %3$s guides', 'puppy' ),
									esc_html( number_format_i18n( ( $puppy_paged - 1 ) * $puppy_per_page + 1 ) ),
									esc_html( number_format_i18n( min( $puppy_total, $puppy_paged * $puppy_per_page ) ) ),
									esc_html( number_format_i18n( $puppy_total ) )
								);
								?>
							</p>
						<?php endif; ?>
					</div>

					<?php if ( have_posts() ) : ?>
						<ul class="hub-list__items">
							<?php
							while ( have_posts() ) :
								the_post();
								?>
								<li class="hub-list__item">
									<?php get_template_part( 'template-parts/archive/post-row', null, puppy_get_hub_post_args( get_post() ) ); ?>
								</li>
								<?php
							endwhile;
							?>
						</ul>

						<?php
						get_template_part(
							'template-parts/components/pagination',
							null,
							array(
								'current' => $puppy_paged,
								'total'   => (int) $wp_query->max_num_pages,
								'summary' => sprintf(
									/* translators: 1: trang hiện tại, 2: tổng số trang, 3: số bài. */
									__( 'Page %1$s of %2$s • %3$s guides', 'puppy' ),
									number_format_i18n( $puppy_paged ),
									number_format_i18n( max( 1, (int) $wp_query->max_num_pages ) ),
									number_format_i18n( puppy_hub_post_count( $puppy_context ) )
								),
								'label'   => __( 'Guides pagination', 'puppy' ),
							)
						);
						?>
					<?php elseif ( ! $puppy_featured ) : ?>
						<p class="hub-list__empty"><?php esc_html_e( 'No guides have been published in this category yet.', 'puppy' ); ?></p>
					<?php endif; ?>
				</section>

				<?php if ( $puppy_has_side ) : ?>
					<aside class="hub-body__aside" aria-label="<?php esc_attr_e( 'Category sidebar', 'puppy' ); ?>">
						<?php
						if ( $puppy_order ) {
							get_template_part( 'template-parts/archive/reading-order', null, $puppy_order );
						}
						?>

						<?php if ( '' !== $puppy_widgets ) : ?>
							<div class="hub-body__widgets">
								<?php dynamic_sidebar( $puppy_widgets ); ?>
							</div>
						<?php endif; ?>
					</aside>
				<?php endif; ?>
			</div>
		</div>
	</main><!-- #main -->

<?php
$puppy_hubs = puppy_get_related_hubs_args( $puppy_context );
if ( $puppy_hubs ) {
	get_template_part( 'template-parts/archive/related-hubs', null, $puppy_hubs );
}

puppy_render_hub_cta( $puppy_context );

