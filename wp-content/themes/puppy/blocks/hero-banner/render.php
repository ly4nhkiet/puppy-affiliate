<?php
/**
 * Render block puppy/hero-banner (frontend).
 *
 * Markup phải khớp với phần preview trong index.js.
 *
 * @package puppy
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (không dùng).
 * @var WP_Block $block      Block instance.
 */

$puppy_hero = wp_parse_args(
	$attributes,
	array(
		'layout'          => 'two',
		'mediaPosition'   => 'right',
		'contentAlign'    => 'left',
		'paddingTop'      => 68,
		'paddingBottom'   => 68,
		'backgroundColor' => 'paper-stone',
		'headingLevel'    => 1,
		'showEyebrow'     => true,
		'showHeading'     => true,
		'showDescription' => true,
		'showButtons'     => true,
		'showTrust'       => true,
		'showImage'       => true,
		'showCaption'     => true,
		'eyebrow'         => '',
		'heading'         => '',
		'description'     => '',
		'buttons'         => array(),
		'trustItems'      => array(),
		'imageId'         => 0,
		'imageUrl'        => '',
		'imageAlt'        => '',
		'caption'         => '',
	)
);

$puppy_style = puppy_block_section_style( $puppy_hero, 'paper-stone' );

// Button: bỏ button không có text.
$puppy_buttons = array();
if ( $puppy_hero['showButtons'] ) {
	foreach ( (array) $puppy_hero['buttons'] as $puppy_button ) {
		$puppy_text = isset( $puppy_button['text'] ) ? trim( wp_strip_all_tags( $puppy_button['text'] ) ) : '';
		if ( '' !== $puppy_text ) {
			$puppy_buttons[] = array(
				'text'    => $puppy_text,
				'url'     => $puppy_button['url'] ?? '',
				'variant' => ( $puppy_button['variant'] ?? '' ) === 'secondary' ? 'secondary' : 'primary',
				'size'    => 'md',
				'new_tab' => ! empty( $puppy_button['newTab'] ),
				'icon'    => ! empty( $puppy_button['arrow'] ) ? 'arrow-right' : '',
				'class'   => ( $puppy_button['variant'] ?? '' ) === 'secondary' ? 'btn-filled' : '',
			);
		}
	}
}

$puppy_trust_items = array();
if ( $puppy_hero['showTrust'] ) {
	$puppy_trust_items = array_values( array_filter( array_map( 'trim', array_map( 'strval', (array) $puppy_hero['trustItems'] ) ) ) );
}

$puppy_has_image = $puppy_hero['showImage'] && ( $puppy_hero['imageId'] || $puppy_hero['imageUrl'] );
$puppy_two_col   = 'one' !== $puppy_hero['layout'] && $puppy_has_image;

$puppy_classes = array( 'block-section', 'hero-banner', $puppy_two_col ? 'hero-banner--two' : 'hero-banner--one' );
if ( $puppy_two_col && 'left' === $puppy_hero['mediaPosition'] ) {
	$puppy_classes[] = 'hero-banner--media-left';
}
if ( 'one' === $puppy_hero['layout'] && 'center' === $puppy_hero['contentAlign'] ) {
	$puppy_classes[] = 'hero-banner--center';
}

$puppy_heading_tag = 2 === (int) $puppy_hero['headingLevel'] ? 'h2' : 'h1';

$puppy_wrapper = get_block_wrapper_attributes(
	array(
		'class' => implode( ' ', $puppy_classes ),
		'style' => $puppy_style,
	)
);
?>
<section <?php echo $puppy_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() đã escape. ?>>
	<div class="site-container">
		<div class="hero-banner__grid">
			<div class="hero-banner__content">
				<?php if ( $puppy_hero['showEyebrow'] && $puppy_hero['eyebrow'] ) : ?>
					<p class="hero-banner__eyebrow"><?php echo wp_kses_post( $puppy_hero['eyebrow'] ); ?></p>
				<?php endif; ?>

				<?php if ( $puppy_hero['showHeading'] && $puppy_hero['heading'] ) : ?>
					<<?php echo esc_html( $puppy_heading_tag ); ?> class="hero-banner__title"><?php echo wp_kses_post( $puppy_hero['heading'] ); ?></<?php echo esc_html( $puppy_heading_tag ); ?>>
				<?php endif; ?>

				<?php if ( $puppy_hero['showDescription'] && $puppy_hero['description'] ) : ?>
					<p class="hero-banner__desc"><?php echo wp_kses_post( $puppy_hero['description'] ); ?></p>
				<?php endif; ?>

				<?php if ( $puppy_buttons ) : ?>
					<div class="hero-banner__actions">
						<?php
						foreach ( $puppy_buttons as $puppy_button ) {
							get_template_part( 'template-parts/components/button', null, $puppy_button );
						}
						?>
					</div>
				<?php endif; ?>

				<?php if ( $puppy_trust_items ) : ?>
					<ul class="hero-banner__trust">
						<?php foreach ( $puppy_trust_items as $puppy_item ) : ?>
							<li><?php echo wp_kses_post( $puppy_item ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>

			<?php if ( $puppy_has_image ) : ?>
				<figure class="hero-banner__media">
					<?php
					if ( $puppy_hero['imageId'] && wp_attachment_is_image( $puppy_hero['imageId'] ) ) {
						$puppy_img_attrs = array(
							'class'         => 'hero-banner__image',
							'loading'       => 'eager',
							'fetchpriority' => 'high',
							'decoding'      => 'async',
							'sizes'         => $puppy_two_col ? '(min-width: 1024px) 560px, 100vw' : '(min-width: 1024px) 768px, 100vw',
						);
						if ( $puppy_hero['imageAlt'] ) {
							$puppy_img_attrs['alt'] = $puppy_hero['imageAlt'];
						}
						echo wp_get_attachment_image( (int) $puppy_hero['imageId'], 'large', false, $puppy_img_attrs );
					} else {
						printf(
							'<img class="hero-banner__image" src="%1$s" alt="%2$s" loading="eager" fetchpriority="high" decoding="async">',
							esc_url( $puppy_hero['imageUrl'] ),
							esc_attr( $puppy_hero['imageAlt'] )
						);
					}
					?>
					<?php if ( $puppy_hero['showCaption'] && $puppy_hero['caption'] ) : ?>
						<figcaption class="hero-banner__caption"><?php echo wp_kses_post( $puppy_hero['caption'] ); ?></figcaption>
					<?php endif; ?>
				</figure>
			<?php endif; ?>
		</div>
	</div>
</section>
