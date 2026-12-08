<?php
/**
 * Component: Section header (tiêu đề + mô tả đầu section).
 *
 * Dùng trong render.php của block (puppy/problem…) và block độc lập puppy/section-heading.
 * Editor tương ứng: puppyBlockEditor.SectionHeader (blocks/shared/editor.js).
 *
 * get_template_part( 'template-parts/components/section-header', null, array(
 *     'eyebrow'     => '01 • Why This Course Exists', // dòng nhỏ màu nhấn phía trên tiêu đề (HTML), rỗng = không có
 *     'heading'     => 'Sound Familiar? …',   // HTML từ RichText
 *     'description' => 'Select the exact…',   // HTML từ RichText
 *     'level'       => 2,                     // 1–6 (sai / trống = 2); chỉ đổi thẻ, cỡ chữ giữ text-h2
 *     'align'       => 'left',                // left | center
 *     'size'        => 'default',             // default (text-h2) | sm (text-h2-post — section trong cột nội dung)
 *     'wide'        => false,                 // true = bỏ giới hạn 37rem, rộng theo cột
 *     'link_text'   => 'Browse All Free Guides', // CTA link (tùy chọn): cần cả text + url mới render
 *     'link_url'    => '/guides/',
 *     'link_new_tab' => false,
 *     'heading_color'     => '',              // slug palette theme.json, rỗng = mặc định
 *     'description_color' => '',
 *     'link_color'        => '',
 *     'class'       => '',
 * ) );
 *
 * @package puppy
 */

$puppy_args = wp_parse_args(
	$args ?? array(),
	array(
		'eyebrow'           => '',
		'heading'           => '',
		'description'       => '',
		'level'             => 2,
		'align'             => 'left',
		'size'              => 'default',
		'wide'              => false,
		'link_text'         => '',
		'link_url'          => '',
		'link_new_tab'      => false,
		'heading_color'     => '',
		'description_color' => '',
		'link_color'        => '',
		'class'             => '',
	)
);

$puppy_eyebrow     = trim( (string) $puppy_args['eyebrow'] );
$puppy_heading     = trim( (string) $puppy_args['heading'] );
$puppy_description = trim( (string) $puppy_args['description'] );
$puppy_link_text   = trim( wp_strip_all_tags( (string) $puppy_args['link_text'] ) );
$puppy_link_url    = trim( (string) $puppy_args['link_url'] );
$puppy_has_link    = '' !== $puppy_link_text && '' !== $puppy_link_url;

if ( '' === $puppy_eyebrow && '' === $puppy_heading && '' === $puppy_description && ! $puppy_has_link ) {
	return;
}

// Màu chữ: slug palette → biến CSS (section.css đọc, không có thì dùng màu mặc định).
$puppy_style = '';
foreach (
	array(
		'heading_color'     => '--section-title-color',
		'description_color' => '--section-desc-color',
		'link_color'        => '--section-link-color',
	) as $puppy_key => $puppy_var
) {
	$puppy_slug = sanitize_key( (string) $puppy_args[ $puppy_key ] );
	if ( '' !== $puppy_slug ) {
		$puppy_style .= sprintf( '%s:var(--wp--preset--color--%s);', $puppy_var, $puppy_slug );
	}
}

$puppy_level   = (int) $puppy_args['level'];
$puppy_tag     = 'h' . ( $puppy_level >= 1 && $puppy_level <= 6 ? $puppy_level : 2 );
$puppy_classes = array_filter(
	array(
		'block-section__header',
		'center' === $puppy_args['align'] ? 'block-section__header--center' : '',
		$puppy_has_link ? 'block-section__header--with-link' : '',
		'sm' === $puppy_args['size'] ? 'block-section__header--sm' : '',
		$puppy_args['wide'] ? 'block-section__header--wide' : '',
		$puppy_args['class'],
	)
);
?>
<div class="<?php echo esc_attr( implode( ' ', $puppy_classes ) ); ?>"<?php echo '' !== $puppy_style ? ' style="' . esc_attr( $puppy_style ) . '"' : ''; ?>>
	<?php if ( $puppy_has_link ) : ?>
		<div class="block-section__header-main">
	<?php endif; ?>
	<?php if ( '' !== $puppy_eyebrow ) : ?>
		<p class="block-section__eyebrow"><?php echo wp_kses_post( $puppy_eyebrow ); ?></p>
	<?php endif; ?>
	<?php if ( '' !== $puppy_heading ) : ?>
		<<?php echo esc_html( $puppy_tag ); ?> class="block-section__title"><?php echo wp_kses_post( $puppy_heading ); ?></<?php echo esc_html( $puppy_tag ); ?>>
	<?php endif; ?>
	<?php if ( '' !== $puppy_description ) : ?>
		<p class="block-section__desc"><?php echo wp_kses_post( $puppy_description ); ?></p>
	<?php endif; ?>
	<?php if ( $puppy_has_link ) : ?>
		</div>
		<a
			class="link-cta block-section__link<?php echo '' !== (string) $puppy_args['link_color'] ? ' block-section__link--custom' : ''; ?>"
			href="<?php echo esc_url( $puppy_link_url ); ?>"
			<?php if ( $puppy_args['link_new_tab'] ) : ?>
				target="_blank" rel="noopener"
			<?php endif; ?>
		><?php echo esc_html( $puppy_link_text ); ?><svg class="link-cta__icon" width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 8h10M9 4l4 4-4 4"/></svg></a>
	<?php endif; ?>
</div>
