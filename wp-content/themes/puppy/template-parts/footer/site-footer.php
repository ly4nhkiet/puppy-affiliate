<?php
/**
 * Nội dung footer: Affiliate Disclosure, logo + mô tả, các cột menu, copyright.
 *
 * Gọi từ puppy_render_footer() (inc/footer.php) — dữ liệu đã chuẩn bị sẵn trong $args,
 * template không đọc theme_mod / menu trực tiếp. Style: src/css/footer.css.
 *
 * $args:
 * - disclosure   (string) HTML đã cho phép (strong, em, a…), rỗng = ẩn
 * - logo_id      (int)    ảnh logo nền tối, 0 = assets/images/logo-light.svg
 * - description  (string) đoạn mô tả dưới logo
 * - columns      (array)  [ location => { title, html } ] (html = wp_nav_menu)
 * - copyright    (string)
 * - bottom_right (string) rỗng = ẩn
 *
 * @package puppy
 */

$puppy_args = wp_parse_args(
	$args ?? array(),
	array(
		'disclosure'   => '',
		'logo_id'      => 0,
		'description'  => '',
		'columns'      => array(),
		'copyright'    => '',
		'bottom_right' => '',
	)
);

$puppy_site_name = get_bloginfo( 'name', 'display' );
$puppy_columns   = (array) $puppy_args['columns'];
?>
<?php if ( '' !== trim( wp_strip_all_tags( (string) $puppy_args['disclosure'] ) ) ) : ?>
	<div class="site-footer__disclosure">
		<p><?php echo wp_kses( $puppy_args['disclosure'], puppy_footer_allowed_html() ); ?></p>
	</div>
<?php endif; ?>

<div class="site-footer__main site-footer__main--cols-<?php echo esc_attr( (string) count( $puppy_columns ) ); ?>">
	<div class="site-footer__brand">
		<a class="site-footer__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<?php
			$puppy_logo = $puppy_args['logo_id']
				? wp_get_attachment_image(
					$puppy_args['logo_id'],
					'medium',
					false,
					array(
						'alt'     => $puppy_site_name,
						'loading' => 'lazy',
					)
				)
				: '';

			if ( $puppy_logo ) {
				echo $puppy_logo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() đã escape.
			} else {
				?>
				<img src="<?php echo esc_url( puppy_asset_url( 'images/logo-light.svg' ) ); ?>" width="506" height="56" alt="<?php echo esc_attr( $puppy_site_name ); ?>" loading="lazy">
				<?php
			}
			?>
		</a>

		<?php if ( '' !== trim( (string) $puppy_args['description'] ) ) : ?>
			<p class="site-footer__desc"><?php echo esc_html( $puppy_args['description'] ); ?></p>
		<?php endif; ?>
	</div>

	<?php foreach ( $puppy_columns as $puppy_location => $puppy_column ) : ?>
		<?php $puppy_heading_id = 'site-footer-' . sanitize_html_class( $puppy_location ); ?>
		<nav class="site-footer__col" aria-labelledby="<?php echo esc_attr( $puppy_heading_id ); ?>">
			<h2 class="site-footer__title" id="<?php echo esc_attr( $puppy_heading_id ); ?>"><?php echo esc_html( $puppy_column['title'] ); ?></h2>
			<?php echo $puppy_column['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_nav_menu() đã escape. ?>
		</nav>
	<?php endforeach; ?>
</div>

<?php if ( '' !== trim( (string) $puppy_args['copyright'] ) || '' !== trim( (string) $puppy_args['bottom_right'] ) ) : ?>
<div class="site-footer__bottom">
	<?php if ( '' !== trim( (string) $puppy_args['copyright'] ) ) : ?>
		<p class="site-footer__copy"><?php echo esc_html( $puppy_args['copyright'] ); ?></p>
	<?php endif; ?>
	<?php if ( '' !== trim( (string) $puppy_args['bottom_right'] ) ) : ?>
		<p class="site-footer__note"><?php echo esc_html( $puppy_args['bottom_right'] ); ?></p>
	<?php endif; ?>
</div>
<?php endif; ?>
