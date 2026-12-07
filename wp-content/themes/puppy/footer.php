<?php
/**
 * The template for displaying the footer
 *
 * Contains the closing of the #content div and all content after.
 * Nội dung footer: inc/footer.php (Menus + Customizer → Footer), template-parts/footer/site-footer.php.
 *
 * @link https://developer.wordpress.org/themes/basics/template-files/#template-partials
 *
 * @package puppy
 */

?>

	<footer id="colophon" class="site-footer">
		<div class="site-container js-site-footer">
			<?php puppy_render_footer(); ?>
		</div>
	</footer><!-- #colophon -->
</div><!-- #page -->

<?php wp_footer(); ?>

</body>
</html>
