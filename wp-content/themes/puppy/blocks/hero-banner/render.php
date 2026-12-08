<?php
/**
 * Render block puppy/hero-banner (frontend).
 *
 * Markup phải khớp với phần preview trong index.js.
 *
 * Cột nội dung: [badge + dòng meta "Updated …"] → eyebrow → tiêu đề → mô tả → buttons →
 * dòng cam kết, hoặc (khi bật tác giả / ghi chú) phần chân: ảnh + dòng tác giả • cam kết → ghi chú nhỏ.
 * Cột media (mediaStyle): image = ảnh + chú thích | card = card trắng: ảnh + link nổi trên ảnh +
 * bảng "Program Snapshot" (nhãn / giá trị) + link CTA + ghi chú.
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
		'layout'                => 'two',
		'mediaPosition'         => 'right',
		'contentAlign'          => 'left',
		'paddingTop'            => 68,
		'paddingBottom'         => 68,
		'backgroundColor'       => 'transparent',
		'headingLevel'          => 1,
		'showBadge'             => false,
		'showMeta'              => false,
		'showEyebrow'           => true,
		'showHeading'           => true,
		'showDescription'       => true,
		'showButtons'           => true,
		'showTrust'             => true,
		'showImage'             => true,
		'showCaption'           => true,
		'showAuthor'            => false,
		'showNote'              => false,
		'mediaStyle'            => 'image',
		'badge'                 => '',
		'badgeVariant'          => 'green',
		'meta'                  => '',
		'eyebrow'               => '',
		'heading'               => '',
		'description'           => '',
		'buttons'               => array(),
		'trustItems'            => array(),
		'authorText'            => '',
		'authorImageId'         => 0,
		'authorImageUrl'        => '',
		'authorImageAlt'        => '',
		'note'                  => '',
		'noteDivider'           => false,
		'imageId'               => 0,
		'imageUrl'              => '',
		'imageAlt'              => '',
		'caption'               => '',
		'mediaLinkText'         => '',
		'mediaLinkUrl'          => '',
		'mediaLinkNewTab'       => false,
		'mediaLinkSponsored'    => false,
		'snapshotTitle'         => '',
		'snapshotSubtitle'      => '',
		'snapshotLabel'         => '',
		'snapshotRows'          => array(),
		'snapshotLinkText'      => '',
		'snapshotLinkUrl'       => '',
		'snapshotLinkNewTab'    => false,
		'snapshotLinkSponsored' => false,
		'snapshotNote'          => '',
	)
);

$puppy_has = static function ( $value ) {
	return '' !== trim( wp_strip_all_tags( (string) $value ) );
};

// Thuộc tính rel / target của link (tab mới, affiliate).
$puppy_link_attrs = static function ( $new_tab, $sponsored ) {
	$rel = array();
	if ( $new_tab ) {
		$rel[] = 'noopener';
	}
	if ( $sponsored ) {
		$rel[] = 'sponsored';
	}
	return ( $new_tab ? ' target="_blank"' : '' ) . ( $rel ? ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"' : '' );
};

$puppy_style = puppy_block_section_style( $puppy_hero );

// Button: bỏ button không có text.
$puppy_buttons = array();
if ( $puppy_hero['showButtons'] ) {
	foreach ( (array) $puppy_hero['buttons'] as $puppy_button ) {
		$puppy_text = isset( $puppy_button['text'] ) ? trim( wp_strip_all_tags( $puppy_button['text'] ) ) : '';
		if ( '' !== $puppy_text ) {
			$puppy_new_tab   = ! empty( $puppy_button['newTab'] );
			$puppy_buttons[] = array(
				'text'       => $puppy_text,
				'url'        => $puppy_button['url'] ?? '',
				'variant'    => ( $puppy_button['variant'] ?? '' ) === 'secondary' ? 'secondary' : 'primary',
				'size'       => 'md',
				'new_tab'    => $puppy_new_tab,
				'rel'        => ! empty( $puppy_button['sponsored'] ) ? 'sponsored' : '',
				/* translators: %s: button text. */
				'aria_label' => $puppy_new_tab ? sprintf( __( '%s (opens in a new tab)', 'puppy' ), $puppy_text ) : '',
				'icon'       => ! empty( $puppy_button['arrow'] ) ? 'arrow-right' : '',
				'class'      => ( $puppy_button['variant'] ?? '' ) === 'secondary' ? 'btn-filled' : '',
			);
		}
	}
}

$puppy_trust_items = array();
if ( $puppy_hero['showTrust'] ) {
	$puppy_trust_items = array_values( array_filter( array_map( 'trim', array_map( 'strval', (array) $puppy_hero['trustItems'] ) ) ) );
}

// Badge + dòng meta phía trên eyebrow. {updated} = ngày sửa trang gần nhất (vd. "Dec 2026").
$puppy_badge = $puppy_hero['showBadge'] && $puppy_has( $puppy_hero['badge'] );
$puppy_meta  = '';
if ( $puppy_hero['showMeta'] && $puppy_has( $puppy_hero['meta'] ) ) {
	$puppy_meta = str_replace( '{updated}', esc_html( (string) get_the_modified_date( 'M Y' ) ), (string) $puppy_hero['meta'] );
}

// Tác giả (ảnh tròn + dòng "Evaluated by…") và ghi chú nhỏ.
$puppy_author       = $puppy_hero['showAuthor'] && $puppy_has( $puppy_hero['authorText'] );
$puppy_author_image = $puppy_author ? puppy_block_item_image(
	array(
		'imageId'  => $puppy_hero['authorImageId'],
		'imageUrl' => $puppy_hero['authorImageUrl'],
		'imageAlt' => $puppy_hero['authorImageAlt'],
	),
	'hero-banner__avatar',
	'2.25rem',
	'thumbnail'
) : '';
$puppy_note         = $puppy_hero['showNote'] && $puppy_has( $puppy_hero['note'] );

// Media: kiểu "card" hiện cột phải cả khi chưa có ảnh (còn bảng snapshot).
$puppy_card      = 'card' === $puppy_hero['mediaStyle'];
$puppy_has_image = $puppy_hero['showImage'] && ( $puppy_hero['imageId'] || $puppy_hero['imageUrl'] );

$puppy_rows = array();
if ( $puppy_card ) {
	foreach ( (array) $puppy_hero['snapshotRows'] as $puppy_row ) {
		if ( is_array( $puppy_row ) && ( $puppy_has( $puppy_row['label'] ?? '' ) || $puppy_has( $puppy_row['value'] ?? '' ) ) ) {
			$puppy_rows[] = $puppy_row;
		}
	}
}
$puppy_snapshot_link = $puppy_card && $puppy_has( $puppy_hero['snapshotLinkText'] ) && '' !== trim( (string) $puppy_hero['snapshotLinkUrl'] );
$puppy_media_link    = $puppy_card && $puppy_has_image && $puppy_has( $puppy_hero['mediaLinkText'] ) && '' !== trim( (string) $puppy_hero['mediaLinkUrl'] );
$puppy_has_snapshot  = $puppy_card && ( $puppy_rows || $puppy_has( $puppy_hero['snapshotTitle'] ) || $puppy_snapshot_link );

$puppy_has_media = $puppy_hero['showImage'] && ( $puppy_has_image || $puppy_has_snapshot );
$puppy_two_col   = 'one' !== $puppy_hero['layout'] && $puppy_has_media;

$puppy_classes = array( 'block-section', 'hero-banner', $puppy_two_col ? 'hero-banner--two' : 'hero-banner--one' );
if ( $puppy_card ) {
	$puppy_classes[] = 'hero-banner--card';
}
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

$puppy_ext_icon = '<svg class="link-cta__icon" width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 11 11 5M6 5h5v5"/></svg>';
?>
<section <?php echo $puppy_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() đã escape. ?>>
	<div class="site-container">
		<div class="hero-banner__grid">
			<div class="hero-banner__content">
				<?php if ( $puppy_badge || '' !== $puppy_meta ) : ?>
					<div class="hero-banner__top">
						<?php
						if ( $puppy_badge ) {
							get_template_part(
								'template-parts/components/badge',
								null,
								array(
									'text'    => $puppy_hero['badge'],
									'variant' => in_array( $puppy_hero['badgeVariant'], array( 'green', 'amber', 'neutral' ), true ) ? $puppy_hero['badgeVariant'] : 'green',
								)
							);
						}
						?>
						<?php if ( '' !== $puppy_meta ) : ?>
							<span class="hero-banner__meta"><?php echo wp_kses_post( $puppy_meta ); ?></span>
						<?php endif; ?>
					</div>
				<?php endif; ?>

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

				<?php if ( $puppy_author || $puppy_note ) : ?>
					<div class="hero-banner__foot<?php echo ! $puppy_author && ! $puppy_trust_items && ! $puppy_hero['noteDivider'] ? ' hero-banner__foot--plain' : ''; ?>">
						<?php if ( $puppy_author || $puppy_trust_items ) : ?>
							<div class="hero-banner__byline">
								<?php if ( $puppy_author ) : ?>
									<?php echo $puppy_author_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- puppy_block_item_image() đã escape. ?>
									<p class="hero-banner__author"><?php echo wp_kses_post( $puppy_hero['authorText'] ); ?></p>
								<?php endif; ?>
								<?php if ( $puppy_trust_items ) : ?>
									<ul class="hero-banner__trust">
										<?php foreach ( $puppy_trust_items as $puppy_item ) : ?>
											<li><?php echo wp_kses_post( $puppy_item ); ?></li>
										<?php endforeach; ?>
									</ul>
								<?php endif; ?>
							</div>
						<?php endif; ?>
						<?php if ( $puppy_note ) : ?>
							<p class="hero-banner__note"><?php echo wp_kses_post( $puppy_hero['note'] ); ?></p>
						<?php endif; ?>
					</div>
				<?php elseif ( $puppy_trust_items ) : ?>
					<ul class="hero-banner__trust">
						<?php foreach ( $puppy_trust_items as $puppy_item ) : ?>
							<li><?php echo wp_kses_post( $puppy_item ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>

			<?php if ( $puppy_has_media ) : ?>
				<?php
				$puppy_image_html = '';
				if ( $puppy_has_image ) {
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
						$puppy_image_html = wp_get_attachment_image( (int) $puppy_hero['imageId'], 'large', false, $puppy_img_attrs );
					} else {
						$puppy_image_html = sprintf(
							'<img class="hero-banner__image" src="%1$s" alt="%2$s" loading="eager" fetchpriority="high" decoding="async">',
							esc_url( $puppy_hero['imageUrl'] ),
							esc_attr( $puppy_hero['imageAlt'] )
						);
					}
				}
				?>
				<?php if ( $puppy_card ) : ?>
					<div class="hero-banner__media hero-banner__card">
						<?php if ( $puppy_image_html ) : ?>
							<div class="hero-banner__card-media">
								<?php echo $puppy_image_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() / đã escape ở trên. ?>
								<?php if ( $puppy_media_link ) : ?>
									<a class="hero-banner__media-link" href="<?php echo esc_url( $puppy_hero['mediaLinkUrl'] ); ?>"<?php echo $puppy_link_attrs( $puppy_hero['mediaLinkNewTab'], $puppy_hero['mediaLinkSponsored'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- đã escape trong hàm. ?>>
										<svg class="hero-banner__play" width="10" height="10" viewBox="0 0 10 10" aria-hidden="true" focusable="false"><path d="M2 1.2v7.6L8.5 5z" fill="currentColor"/></svg>
										<span><?php echo wp_kses_post( $puppy_hero['mediaLinkText'] ); ?></span>
										<?php echo $puppy_ext_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG tĩnh. ?>
									</a>
								<?php endif; ?>
							</div>
						<?php endif; ?>

						<?php if ( $puppy_has_snapshot ) : ?>
							<div class="hero-banner__snapshot">
								<?php if ( $puppy_has( $puppy_hero['snapshotTitle'] ) || $puppy_has( $puppy_hero['snapshotLabel'] ) ) : ?>
									<div class="hero-banner__snapshot-head">
										<div>
											<?php if ( $puppy_has( $puppy_hero['snapshotTitle'] ) ) : ?>
												<p class="hero-banner__snapshot-title"><?php echo wp_kses_post( $puppy_hero['snapshotTitle'] ); ?></p>
											<?php endif; ?>
											<?php if ( $puppy_has( $puppy_hero['snapshotSubtitle'] ) ) : ?>
												<p class="hero-banner__snapshot-subtitle"><?php echo wp_kses_post( $puppy_hero['snapshotSubtitle'] ); ?></p>
											<?php endif; ?>
										</div>
										<?php if ( $puppy_has( $puppy_hero['snapshotLabel'] ) ) : ?>
											<span class="hero-banner__snapshot-label"><?php echo wp_kses_post( $puppy_hero['snapshotLabel'] ); ?></span>
										<?php endif; ?>
									</div>
								<?php endif; ?>

								<?php if ( $puppy_rows ) : ?>
									<dl class="hero-banner__specs">
										<?php foreach ( $puppy_rows as $puppy_row ) : ?>
											<div class="hero-banner__spec">
												<dt><?php echo wp_kses_post( (string) ( $puppy_row['label'] ?? '' ) ); ?></dt>
												<dd><?php echo wp_kses_post( (string) ( $puppy_row['value'] ?? '' ) ); ?></dd>
											</div>
										<?php endforeach; ?>
									</dl>
								<?php endif; ?>

								<?php if ( $puppy_snapshot_link || $puppy_has( $puppy_hero['snapshotNote'] ) ) : ?>
									<div class="hero-banner__snapshot-foot">
										<?php if ( $puppy_snapshot_link ) : ?>
											<a class="link-cta" href="<?php echo esc_url( $puppy_hero['snapshotLinkUrl'] ); ?>"<?php echo $puppy_link_attrs( $puppy_hero['snapshotLinkNewTab'], $puppy_hero['snapshotLinkSponsored'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- đã escape trong hàm. ?>><?php echo wp_kses_post( $puppy_hero['snapshotLinkText'] ); ?><?php echo $puppy_ext_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG tĩnh. ?></a>
										<?php endif; ?>
										<?php if ( $puppy_has( $puppy_hero['snapshotNote'] ) ) : ?>
											<span class="hero-banner__snapshot-note"><?php echo wp_kses_post( $puppy_hero['snapshotNote'] ); ?></span>
										<?php endif; ?>
									</div>
								<?php endif; ?>
							</div>
						<?php endif; ?>
					</div>
				<?php else : ?>
					<figure class="hero-banner__media">
						<?php echo $puppy_image_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() / đã escape ở trên. ?>
						<?php if ( $puppy_hero['showCaption'] && $puppy_hero['caption'] ) : ?>
							<figcaption class="hero-banner__caption"><?php echo wp_kses_post( $puppy_hero['caption'] ); ?></figcaption>
						<?php endif; ?>
					</figure>
				<?php endif; ?>
			<?php endif; ?>
		</div>
	</div>
</section>
