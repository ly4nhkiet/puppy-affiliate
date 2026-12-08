<?php
/**
 * Render block puppy/package-options (frontend).
 *
 * <div class="packages">
 *   <div class="packages__grid">
 *     <div class="package [package--highlight]">
 *       <p class="package__label"> | <span class="badge"> (gói nổi bật)
 *       <h3 class="package__title"> · <ul class="package__features"><li>…</li></ul>
 *     </div>
 *   </div>
 *   <div class="packages__footer"><p class="packages__note"> · <div class="packages__actions"><a class="btn …"></div></div>
 * </div>
 * Phần rỗng không render; button cần cả text và URL (component button.php).
 * Markup phải khớp phần preview trong index.js. Style: src/css/blocks/package-options.css.
 *
 * @package puppy
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (không dùng).
 * @var WP_Block $block      Block instance.
 */

$puppy_pk = wp_parse_args(
	$attributes,
	array(
		'titleTag'        => 'h3',
		'options'         => array(),
		'showNote'        => true,
		'note'            => '',
		'showButton'      => true,
		'buttonText'      => '',
		'buttonUrl'       => '',
		'buttonVariant'   => 'primary',
		'buttonArrow'     => true,
		'buttonNewTab'    => true,
		'buttonSponsored' => true,
	)
);

$puppy_has = static function ( $value ) {
	return '' !== trim( wp_strip_all_tags( (string) $value ) );
};

$puppy_options = array();
foreach ( (array) $puppy_pk['options'] as $puppy_option ) {
	if ( ! is_array( $puppy_option ) ) {
		continue;
	}
	$puppy_features = array_values( array_filter( array_map( 'strval', (array) ( $puppy_option['features'] ?? array() ) ), $puppy_has ) );
	if ( $puppy_has( $puppy_option['title'] ?? '' ) || $puppy_has( $puppy_option['label'] ?? '' ) || $puppy_features ) {
		$puppy_option['features'] = $puppy_features;
		$puppy_options[]          = $puppy_option;
	}
}

$puppy_note = $puppy_pk['showNote'] && $puppy_has( $puppy_pk['note'] );

$puppy_button      = array();
$puppy_button_text = trim( wp_strip_all_tags( (string) $puppy_pk['buttonText'] ) );
if ( $puppy_pk['showButton'] && '' !== $puppy_button_text && '' !== trim( (string) $puppy_pk['buttonUrl'] ) ) {
	$puppy_button = array(
		'text'       => $puppy_button_text,
		'url'        => (string) $puppy_pk['buttonUrl'],
		'variant'    => in_array( $puppy_pk['buttonVariant'], array( 'secondary', 'white' ), true ) ? $puppy_pk['buttonVariant'] : 'primary',
		'size'       => 'md',
		'icon'       => $puppy_pk['buttonArrow'] ? 'arrow-right' : '',
		'new_tab'    => (bool) $puppy_pk['buttonNewTab'],
		'rel'        => $puppy_pk['buttonSponsored'] ? 'sponsored' : '',
		/* translators: %s: button text. */
		'aria_label' => $puppy_pk['buttonNewTab'] ? sprintf( __( '%s (opens in a new tab)', 'puppy' ), $puppy_button_text ) : '',
	);
}

if ( ! $puppy_options && ! $puppy_note && ! $puppy_button ) {
	return;
}

$puppy_title_tag = in_array( $puppy_pk['titleTag'], array( 'h3', 'h4', 'p' ), true ) ? $puppy_pk['titleTag'] : 'h3';
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'packages' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() đã escape. ?>>
	<?php if ( $puppy_options ) : ?>
		<div class="packages__grid packages__grid--<?php echo esc_attr( (string) min( 3, count( $puppy_options ) ) ); ?>">
			<?php foreach ( $puppy_options as $puppy_option ) : ?>
				<?php $puppy_highlight = ! empty( $puppy_option['highlight'] ); ?>
				<div class="package<?php echo $puppy_highlight ? ' package--highlight' : ''; ?>">
					<?php if ( $puppy_has( $puppy_option['label'] ?? '' ) ) : ?>
						<?php if ( $puppy_highlight ) : ?>
							<?php
							get_template_part(
								'template-parts/components/badge',
								null,
								array(
									'text'  => $puppy_option['label'],
									'class' => 'package__badge',
								)
							);
							?>
						<?php else : ?>
							<p class="package__label"><?php echo wp_kses_post( $puppy_option['label'] ); ?></p>
						<?php endif; ?>
					<?php endif; ?>

					<?php if ( $puppy_has( $puppy_option['title'] ?? '' ) ) : ?>
						<<?php echo esc_html( $puppy_title_tag ); ?> class="package__title"><?php echo wp_kses_post( $puppy_option['title'] ); ?></<?php echo esc_html( $puppy_title_tag ); ?>>
					<?php endif; ?>

					<?php if ( $puppy_option['features'] ) : ?>
						<ul class="package__features">
							<?php foreach ( $puppy_option['features'] as $puppy_feature ) : ?>
								<li><?php echo wp_kses_post( $puppy_feature ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ( $puppy_note || $puppy_button ) : ?>
		<div class="packages__footer">
			<?php if ( $puppy_note ) : ?>
				<p class="packages__note"><?php echo wp_kses_post( $puppy_pk['note'] ); ?></p>
			<?php endif; ?>
			<?php if ( $puppy_button ) : ?>
				<div class="packages__actions">
					<?php get_template_part( 'template-parts/components/button', null, $puppy_button ); ?>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>
