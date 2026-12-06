<?php
/**
 * Logo trong header.
 *
 * Ưu tiên logo upload trong Customizer (Site Identity → Logo);
 * chưa có thì dùng logo mặc định của theme (assets/images/logo.svg).
 * Chiều cao tối đa 36px (src/css/header.css).
 *
 * @package puppy
 */

if ( has_custom_logo() ) {
	the_custom_logo();
	return;
}

?>
<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="custom-logo-link" rel="home">
	<img
		class="custom-logo"
		src="<?php echo esc_url( puppy_asset_url( 'images/logo.svg' ) ); ?>"
		width="506"
		height="56"
		alt="<?php echo esc_attr( get_bloginfo( 'name', 'display' ) ); ?>"
	>
</a>
