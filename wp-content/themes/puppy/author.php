<?php
/**
 * Trang tác giả (/author/<user_nicename>/).
 *
 * Header (breadcrumb, ảnh, tên H1, chức danh, giới thiệu, số bài, link) → danh sách bài + phân trang
 * (cùng kiểu trang hub: post-row) | cột phải widget. Dữ liệu: inc/author.php; style: src/css/author-page.css
 * + src/css/archive-hub.css.
 *
 * @package puppy
 */

$puppy_author = get_queried_object();

if ( ! $puppy_author instanceof WP_User ) {
	require get_query_template( 'archive' );
	return;
}

global $wp_query;

$puppy_paged    = max( 1, (int) get_query_var( 'paged' ) );
$puppy_per_page = max( 1, (int) $wp_query->get( 'posts_per_page' ) );
$puppy_total    = (int) $wp_query->found_posts;
// Widget cột phải: "Sidebar chuyên mục"; chưa có widget thì dùng chung "Sidebar bài viết".
$puppy_widgets = is_active_sidebar( 'sidebar-archive' ) ? 'sidebar-archive' : ( is_active_sidebar( 'sidebar-post' ) ? 'sidebar-post' : '' );

get_header();

get_template_part( 'template-parts/author/header', null, puppy_get_author_header_args( $puppy_author ) );
?>

	<main id="primary" class="site-main author-main">
		<div class="site-container">
			<div class="hub-body<?php echo '' !== $puppy_widgets ? ' hub-body--has-aside' : ''; ?>">
				<section class="hub-list" aria-labelledby="author-list-title">
					<div class="hub-list__header">
						<h2 class="hub-list__title" id="author-list-title"><?php echo esc_html( puppy_get_author_list_title( $puppy_author ) ); ?></h2>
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
									number_format_i18n( $puppy_total )
								),
								'label'   => __( 'Author guides pagination', 'puppy' ),
							)
						);
						?>
					<?php else : ?>
						<p class="hub-list__empty"><?php esc_html_e( 'This author has not published any guides yet.', 'puppy' ); ?></p>
					<?php endif; ?>
				</section>

				<?php if ( '' !== $puppy_widgets ) : ?>
					<aside class="hub-body__aside" aria-label="<?php esc_attr_e( 'Author sidebar', 'puppy' ); ?>">
						<div class="hub-body__widgets">
							<?php dynamic_sidebar( $puppy_widgets ); ?>
						</div>
					</aside>
				<?php endif; ?>
			</div>
		</div>
	</main><!-- #main -->

<?php
get_footer();
