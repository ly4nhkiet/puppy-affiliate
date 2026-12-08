<?php
/**
 * CTA mặc định cuối trang hub / chuyên mục (khi chưa chọn Synced Pattern).
 *
 * Nền brand-green-tint tràn màn hình: tiêu đề + mô tả (component section-header) + tối đa 2 button
 * (component button.php). Dữ liệu: puppy_render_hub_cta() (inc/archive-hub.php).
 *
 * @package puppy
 */

$puppy_args = wp_parse_args(
	$args ?? array(),
	array(
		'title'   => '',
		'text'    => '',
		'buttons' => array(),
	)
);

if ( '' === trim( $puppy_args['title'] ) && ! $puppy_args['buttons'] ) {
	return;
}
?>
<section class="hub-cta"<?php echo '' !== trim( $puppy_args['title'] ) ? ' aria-label="' . esc_attr( $puppy_args['title'] ) . '"' : ''; ?>>
	<div class="site-container">
		<?php
		get_template_part(
			'template-parts/components/section-header',
			null,
			array(
				'heading'     => esc_html( $puppy_args['title'] ),
				'description' => esc_html( $puppy_args['text'] ),
				'level'       => 2,
				'class'       => 'hub-cta__header',
			)
		);
		?>

		<?php if ( $puppy_args['buttons'] ) : ?>
			<div class="hub-cta__actions">
				<?php
				foreach ( $puppy_args['buttons'] as $puppy_button ) {
					get_template_part( 'template-parts/components/button', null, $puppy_button );
				}
				?>
			</div>
		<?php endif; ?>
	</div>
</section>
