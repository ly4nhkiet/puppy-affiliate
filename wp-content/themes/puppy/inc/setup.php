<?php
/**
 * Theme setup: theme supports, menus, content width, sidebars.
 *
 * @package puppy
 */

/**
 * Sets up theme defaults and registers support for various WordPress features.
 *
 * Note that this function is hooked into the after_setup_theme hook, which
 * runs before the init hook. The init hook is too late for some features, such
 * as indicating support for post thumbnails.
 */
function puppy_setup() {
	/*
		* Make theme available for translation.
		* Translations can be filed in the /languages/ directory.
		* If you're building a theme based on puppy, use a find and replace
		* to change 'puppy' to the name of your theme in all the template files.
		*/
	load_theme_textdomain( 'puppy', get_template_directory() . '/languages' );

	// Add default posts and comments RSS feed links to head.
	add_theme_support( 'automatic-feed-links' );

	/*
		* Let WordPress manage the document title.
		* By adding theme support, we declare that this theme does not use a
		* hard-coded <title> tag in the document head, and expect WordPress to
		* provide it for us.
		*/
	add_theme_support( 'title-tag' );

	/*
		* Enable support for Post Thumbnails on posts and pages.
		*
		* @link https://developer.wordpress.org/themes/functionality/featured-images-post-thumbnails/
		*/
	add_theme_support( 'post-thumbnails' );

	// Excerpt cho Page: block puppy/page-listing lấy mô tả từ post_excerpt của Page.
	add_post_type_support( 'page', 'excerpt' );

	// This theme uses wp_nav_menu() in one location.
	register_nav_menus(
		array(
			'menu-1' => esc_html__( 'Primary', 'puppy' ),
		)
	);

	/*
		* Switch default core markup for search form, comment form, and comments
		* to output valid HTML5.
		*/
	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);

	// Set up the WordPress core custom background feature.
	add_theme_support(
		'custom-background',
		apply_filters(
			'puppy_custom_background_args',
			array(
				'default-color' => 'ffffff',
				'default-image' => '',
			)
		)
	);

	// Add theme support for selective refresh for widgets.
	add_theme_support( 'customize-selective-refresh-widgets' );

	/**
	 * Add support for core custom logo.
	 *
	 * @link https://codex.wordpress.org/Theme_Logo
	 */
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 250,
			'width'       => 250,
			'flex-width'  => true,
			'flex-height' => true,
		)
	);
}
add_action( 'after_setup_theme', 'puppy_setup' );

/**
 * Set the content width in pixels, based on the theme's design and stylesheet.
 *
 * Priority 0 to make it available to lower priority callbacks.
 *
 * @global int $content_width
 */
function puppy_content_width() {
	$GLOBALS['content_width'] = apply_filters( 'puppy_content_width', 640 );
}
add_action( 'after_setup_theme', 'puppy_content_width', 0 );

/**
 * Register widget area.
 *
 * @link https://developer.wordpress.org/themes/functionality/sidebars/#registering-a-sidebar
 */
function puppy_widgets_init() {
	register_sidebar(
		array(
			'name'          => esc_html__( 'Sidebar', 'puppy' ),
			'id'            => 'sidebar-1',
			'description'   => esc_html__( 'Add widgets here.', 'puppy' ),
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget-title">',
			'after_title'   => '</h2>',
		)
	);

	// Cột phải của bài viết đơn, dưới mục lục (template-parts/post/single-body.php).
	register_sidebar(
		array(
			'name'          => esc_html__( 'Sidebar bài viết', 'puppy' ),
			'id'            => 'sidebar-post',
			'description'   => esc_html__( 'Cột phải của bài viết, dưới mục lục “On This Page”. Dùng block Puppy Promo Card cho card quảng bá khóa học.', 'puppy' ),
			'before_widget' => '<div id="%1$s" class="post-widget %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h2 class="post-widget__title">',
			'after_title'   => '</h2>',
		)
	);

	// Cột phải trang chuyên mục, dưới "Read in This Order" (category.php).
	register_sidebar(
		array(
			'name'          => esc_html__( 'Sidebar chuyên mục', 'puppy' ),
			'id'            => 'sidebar-archive',
			'description'   => esc_html__( 'Cột phải trang chuyên mục, dưới “Read in This Order”. Dùng block Puppy Promo Card cho card quảng bá khóa học.', 'puppy' ),
			'before_widget' => '<div id="%1$s" class="post-widget %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h2 class="post-widget__title">',
			'after_title'   => '</h2>',
		)
	);
}
add_action( 'widgets_init', 'puppy_widgets_init' );
