<?php
/**
 * Header trang chuyên mục: breadcrumb, H1, mô tả, ô số liệu + link, tab chuyên mục con.
 *
 * Dữ liệu: puppy_get_hub_header_args() (inc/archive-hub.php). Style: src/css/archive-hub.css,
 * tab: src/css/filter-tabs.css.
 *
 * @package puppy
 */

$puppy_args = wp_parse_args(
	$args ?? array(),
	array(
		'breadcrumbs' => array(),
		'title'       => '',
		'description' => '',
		'stats'       => array(),
		'link_text'   => '',
		'link_url'    => '',
		'tabs'        => array(),
	)
);

$puppy_has_meta = $puppy_args['stats'] || ( '' !== $puppy_args['link_text'] && '' !== $puppy_args['link_url'] );
?>
<header class="hub-header<?php echo $puppy_args['tabs'] ? ' hub-header--has-tabs' : ''; ?>">
	<div class="site-container">
		<?php get_template_part( 'template-parts/components/breadcrumb', null, array( 'items' => $puppy_args['breadcrumbs'] ) ); ?>

		<div class="hub-header__grid<?php echo $puppy_has_meta ? ' hub-header__grid--has-meta' : ''; ?>">
			<div class="hub-header__main">
				<h1 class="hub-header__title"><?php echo esc_html( $puppy_args['title'] ); ?></h1>
				<?php if ( '' !== trim( wp_strip_all_tags( (string) $puppy_args['description'] ) ) ) : ?>
					<div class="hub-header__description"><?php echo wp_kses_post( $puppy_args['description'] ); ?></div>
				<?php endif; ?>
			</div>

			<?php if ( $puppy_has_meta ) : ?>
				<div class="hub-header__meta">
					<?php if ( $puppy_args['stats'] ) : ?>
						<dl class="hub-header__stats">
							<?php foreach ( $puppy_args['stats'] as $puppy_stat ) : ?>
								<div class="hub-header__stat">
									<dt class="hub-header__stat-label"><?php echo esc_html( $puppy_stat['label'] ); ?></dt>
									<dd class="hub-header__stat-value"><?php echo esc_html( $puppy_stat['value'] ); ?></dd>
								</div>
							<?php endforeach; ?>
						</dl>
					<?php endif; ?>

					<?php if ( '' !== $puppy_args['link_text'] && '' !== $puppy_args['link_url'] ) : ?>
						<a class="link-cta hub-header__link" href="<?php echo esc_url( $puppy_args['link_url'] ); ?>"><?php echo esc_html( $puppy_args['link_text'] ); ?><svg class="link-cta__icon" width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 8h10M9 4l4 4-4 4"/></svg></a>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>

		<?php if ( $puppy_args['tabs'] ) : ?>
			<nav class="filter-tabs hub-header__tabs" aria-label="<?php esc_attr_e( 'Guide categories', 'puppy' ); ?>">
				<ul class="filter-tabs__list">
					<?php foreach ( $puppy_args['tabs'] as $puppy_tab ) : ?>
						<li class="filter-tabs__item">
							<a
								class="filter-tabs__link"
								href="<?php echo esc_url( $puppy_tab['url'] ); ?>"
								<?php echo $puppy_tab['current'] ? 'aria-current="page"' : ''; ?>
							><?php echo esc_html( $puppy_tab['label'] ); ?> <span class="filter-tabs__count"><?php echo esc_html( number_format_i18n( $puppy_tab['count'] ) ); ?></span></a>
						</li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>
	</div>
</header>
