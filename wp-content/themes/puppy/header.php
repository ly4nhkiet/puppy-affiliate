<?php
/**
 * The header for our theme
 *
 * This is the template that displays all of the <head> section and everything up until <div id="content">
 *
 * @link https://developer.wordpress.org/themes/basics/template-files/#template-partials
 *
 * @package puppy
 */

?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">

	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div id="page" class="site">
	<a class="skip-link screen-reader-text" href="#primary"><?php esc_html_e( 'Skip to content', 'puppy' ); ?></a>

	<header id="masthead" class="site-header" data-site-header>
		<div class="site-container flex items-center justify-between gap-6 py-4.75">
			<div class="site-branding shrink-0">
				<?php get_template_part( 'template-parts/header/site-logo' ); ?>
			</div>

			<nav
				id="site-navigation"
				class="site-nav"
				aria-label="<?php esc_attr_e( 'Primary menu', 'puppy' ); ?>"
				<?php /* translators: %s: tên mục menu cấp 1. */ ?>
				data-sub-toggle-label="<?php echo esc_attr( __( 'Show submenu: %s', 'puppy' ) ); ?>"
			>
				<div class="site-nav__inner site-container">
					<div class="js-header-cta site-nav__cta md:hidden">
						<?php puppy_render_header_cta(); ?>
					</div>
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'menu-1',
							'menu_id'        => 'primary-menu',
							'menu_class'     => 'site-nav__menu',
							'container'      => false,
							'fallback_cb'    => false,
							'depth'          => 2,
						)
					);
					?>
				</div>
			</nav>

			<div class="flex shrink-0 items-center gap-3">
				<div class="js-header-cta hidden md:block">
					<?php puppy_render_header_cta(); ?>
				</div>

				<button
					type="button"
					class="inline-flex size-10 items-center justify-center rounded-ui text-ink-primary hover:bg-paper-stone focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-green lg:hidden"
					aria-controls="site-navigation"
					aria-expanded="false"
					data-menu-toggle
				>
					<span class="sr-only"><?php esc_html_e( 'Open menu', 'puppy' ); ?></span>
					<svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
						<path class="menu-icon-open" d="M4 7h16M4 12h16M4 17h16" />
						<path class="menu-icon-close" d="M6 6l12 12M18 6L6 18" />
					</svg>
				</button>
			</div>
		</div>
	</header><!-- #masthead -->
