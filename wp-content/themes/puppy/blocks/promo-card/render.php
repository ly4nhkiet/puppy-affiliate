<?php
/**
 * Render block puppy/promo-card (frontend).
 *
 * Kiểu (attribute layout):
 * - card   — cột phải bài viết: badge → tiêu đề → mô tả → button full width → ghi chú.
 * - media  — ngang có ảnh (Editor’s Course Match): hàng trên badge + nhãn phải; ảnh trái, nội dung phải
 *            (tiêu đề, mô tả, danh sách ✓, 2 button).
 * - banner — nền xanh nhạt, vạch trái: tiêu đề, mô tả, button.
 * Phần rỗng / tắt không render; button cần cả text và URL. Badge / button dùng component dùng chung.
 * Markup phải khớp phần preview trong index.js. Style: src/css/blocks/promo-card.css.
 *
 * @package puppy
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (không dùng).
 * @var WP_Block $block      Block instance.
 */

$puppy_card = wp_parse_args(
	$attributes,
	array(
		'layout'             => 'card',
		'showBadge'          => true,
		'badge'              => '',
		'badgeVariant'       => 'amber',
		'showEyebrow'        => false,
		'eyebrow'            => '',
		'showImage'          => false,
		'imageId'            => 0,
		'imageUrl'           => '',
		'imageAlt'           => '',
		'showHeading'        => true,
		'heading'            => '',
		'headingLevel'       => 'h3',
		'showText'           => true,
		'text'               => '',
		'showFeatures'       => false,
		'features'           => array(),
		'showButton'         => true,
		'buttonText'         => '',
		'buttonUrl'          => '',
		'buttonVariant'      => 'primary',
		'buttonNewTab'       => false,
		'buttonSponsored'    => false,
		'showSecondary'      => false,
		'secondaryText'      => '',
		'secondaryUrl'       => '',
		'secondaryVariant'   => 'white',
		'secondaryNewTab'    => false,
		'secondarySponsored' => false,
		'showNote'           => true,
		'note'               => '',
	)
);

$puppy_has = static function ( $value ) {
	return '' !== trim( wp_strip_all_tags( (string) $value ) );
};

$puppy_layout = in_array( $puppy_card['layout'], array( 'card', 'media', 'banner' ), true ) ? $puppy_card['layout'] : 'card';

// Danh sách button hợp lệ (text + URL).
$puppy_buttons = array();
foreach ( array(
	''          => 'button',
	'secondary' => 'secondary',
) as $puppy_prefix => $puppy_key ) {
	$puppy_on   = '' === $puppy_prefix ? $puppy_card['showButton'] : $puppy_card['showSecondary'];
	$puppy_text = trim( wp_strip_all_tags( (string) $puppy_card[ $puppy_key . 'Text' ] ) );
	$puppy_url  = trim( (string) $puppy_card[ $puppy_key . 'Url' ] );

	if ( $puppy_on && '' !== $puppy_text && '' !== $puppy_url ) {
		$puppy_variant   = $puppy_card[ $puppy_key . 'Variant' ];
		$puppy_new_tab   = ! empty( $puppy_card[ $puppy_key . 'NewTab' ] );
		$puppy_buttons[] = array(
			'text'       => $puppy_text,
			'url'        => $puppy_url,
			'variant'    => in_array( $puppy_variant, array( 'primary', 'secondary', 'white' ), true ) ? $puppy_variant : 'primary',
			'size'       => 'md',
			'class'      => 'card' === $puppy_layout ? 'w-full' : '',
			'new_tab'    => $puppy_new_tab,
			'rel'        => ! empty( $puppy_card[ $puppy_key . 'Sponsored' ] ) ? 'sponsored' : '',
			/* translators: %s: button text. */
			'aria_label' => $puppy_new_tab ? sprintf( __( '%s (opens in a new tab)', 'puppy' ), $puppy_text ) : '',
		);
	}
}

$puppy_features = $puppy_card['showFeatures'] ? array_values( array_filter( array_map( 'strval', (array) $puppy_card['features'] ), $puppy_has ) ) : array();

$puppy_badge   = $puppy_card['showBadge'] && $puppy_has( $puppy_card['badge'] );
$puppy_eyebrow = $puppy_card['showEyebrow'] && $puppy_has( $puppy_card['eyebrow'] );
$puppy_heading = $puppy_card['showHeading'] && $puppy_has( $puppy_card['heading'] );
$puppy_text    = $puppy_card['showText'] && $puppy_has( $puppy_card['text'] );
$puppy_note    = $puppy_card['showNote'] && $puppy_has( $puppy_card['note'] );

$puppy_image = '';
if ( $puppy_card['showImage'] ) {
	$puppy_image_id = absint( $puppy_card['imageId'] );
	if ( $puppy_image_id ) {
		$puppy_image = wp_get_attachment_image(
			$puppy_image_id,
			'medium_large',
			false,
			array(
				'class' => 'promo-card__image',
				'sizes' => '(min-width: 768px) 14rem, 100vw',
			)
		);
	} elseif ( '' !== trim( (string) $puppy_card['imageUrl'] ) ) {
		$puppy_image = sprintf( '<img class="promo-card__image" src="%s" alt="%s" loading="lazy" />', esc_url( $puppy_card['imageUrl'] ), esc_attr( $puppy_card['imageAlt'] ) );
	}
}

if ( ! $puppy_badge && ! $puppy_eyebrow && ! $puppy_heading && ! $puppy_text && ! $puppy_features && ! $puppy_buttons && ! $puppy_note && ! $puppy_image ) {
	return;
}

$puppy_level         = in_array( $puppy_card['headingLevel'], array( 'h2', 'h3', 'h4', 'p' ), true ) ? $puppy_card['headingLevel'] : 'h3';
$puppy_badge_variant = in_array( $puppy_card['badgeVariant'], array( 'amber', 'green', 'neutral' ), true ) ? $puppy_card['badgeVariant'] : 'amber';
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'promo-card promo-card--' . $puppy_layout ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() đã escape. ?>>
	<?php if ( $puppy_badge || $puppy_eyebrow ) : ?>
		<div class="promo-card__top">
			<?php
			if ( $puppy_badge ) {
				get_template_part(
					'template-parts/components/badge',
					null,
					array(
						'text'    => $puppy_card['badge'],
						'variant' => $puppy_badge_variant,
					)
				);
			}
			?>
			<?php if ( $puppy_eyebrow ) : ?>
				<span class="promo-card__eyebrow"><?php echo wp_kses_post( $puppy_card['eyebrow'] ); ?></span>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="promo-card__main<?php echo $puppy_image ? ' promo-card__main--has-media' : ''; ?>">
		<?php if ( $puppy_image ) : ?>
			<div class="promo-card__media"><?php echo $puppy_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() / đã escape ở trên. ?></div>
		<?php endif; ?>

		<div class="promo-card__body">
			<?php if ( $puppy_heading ) : ?>
				<<?php echo esc_attr( $puppy_level ); ?> class="promo-card__title"><?php echo wp_kses_post( $puppy_card['heading'] ); ?></<?php echo esc_attr( $puppy_level ); ?>>
			<?php endif; ?>

			<?php if ( $puppy_text ) : ?>
				<p class="promo-card__text"><?php echo wp_kses_post( $puppy_card['text'] ); ?></p>
			<?php endif; ?>

			<?php if ( $puppy_features ) : ?>
				<ul class="promo-card__features">
					<?php foreach ( $puppy_features as $puppy_feature ) : ?>
						<li class="promo-card__feature"><?php echo wp_kses_post( $puppy_feature ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<?php if ( $puppy_buttons ) : ?>
				<div class="promo-card__actions">
					<?php
					foreach ( $puppy_buttons as $puppy_button ) {
						get_template_part( 'template-parts/components/button', null, $puppy_button );
					}
					?>
				</div>
			<?php endif; ?>

			<?php if ( $puppy_note ) : ?>
				<p class="promo-card__note"><?php echo wp_kses_post( $puppy_card['note'] ); ?></p>
			<?php endif; ?>
		</div>
	</div>
</div>
