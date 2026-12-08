<?php
/**
 * Component: Notice (hộp ghi chú / thông báo tĩnh).
 *
 * Gọi:
 *
 * get_template_part( 'template-parts/components/notice', null, array(
 *     'label'   => 'Editorial Note:',  // HTML từ RichText, có thể rỗng
 *     'text'    => 'Program cards…',   // HTML từ RichText
 *     'variant' => 'stone',            // stone | green | amber | neutral | dark | danger
 *     'border'  => 'bar',              // bar | outline | box | plain
 *     'rounded' => false,
 *     'size'    => 'default',          // default (text-meta) | lg (text-body)
 *     'icon'    => false,              // icon "i" trang trí trước nội dung
 *     'title'       => '',               // dòng tiêu đề phía trên (HTML từ RichText), rỗng = không có
 *     'title_style' => 'heading',        // heading (đậm, ink-primary, text-h5) | eyebrow (nhỏ, màu nhấn)
 *     'title_tag'   => 'p',              // h2 | h3 | h4 | p
 *     'items'       => array(),          // danh sách có dấu ✓ dưới nội dung (HTML từ RichText)
 *     'links'       => array(),          // hàng link CTA: array( array( 'text' => …, 'url' => …, 'new_tab' => false ) )
 *     'button'      => array(),          // tham số component button.php (text, url, variant, size…); rỗng = không có
 *     'class'   => '',
 * ) );
 *
 * Class CSS: src/css/notices.css. Editor tương ứng: blocks/notice-bar/index.js.
 *
 * @package puppy
 */

$puppy_args = wp_parse_args(
	$args ?? array(),
	array(
		'label'       => '',
		'text'        => '',
		'variant'     => 'stone',
		'border'      => 'bar',
		'rounded'     => false,
		'size'        => 'default',
		'icon'        => false,
		'title'       => '',
		'title_style' => 'heading',
		'title_tag'   => 'p',
		'items'       => array(),
		'links'       => array(),
		'button'      => array(),
		'class'       => '',
	)
);

$puppy_label = trim( (string) $puppy_args['label'] );
$puppy_text  = trim( (string) $puppy_args['text'] );
$puppy_title = trim( (string) $puppy_args['title'] );
$puppy_items = array_values(
	array_filter(
		(array) $puppy_args['items'],
		static function ( $item ) {
			return '' !== trim( wp_strip_all_tags( (string) $item ) );
		}
	)
);

$puppy_links = array_values(
	array_filter(
		(array) $puppy_args['links'],
		static function ( $link ) {
			return is_array( $link ) && '' !== trim( (string) ( $link['text'] ?? '' ) ) && '' !== trim( (string) ( $link['url'] ?? '' ) );
		}
	)
);

$puppy_has_body = '' !== trim( wp_strip_all_tags( $puppy_label . $puppy_text ) );
$puppy_button   = is_array( $puppy_args['button'] ) && ! empty( $puppy_args['button']['text'] ) && ! empty( $puppy_args['button']['url'] ) ? $puppy_args['button'] : array();

if ( ! $puppy_has_body && ! $puppy_items && ! $puppy_links && ! $puppy_button && '' === wp_strip_all_tags( $puppy_title ) ) {
	return;
}

$puppy_title_tag = in_array( $puppy_args['title_tag'], array( 'h2', 'h3', 'h4', 'p' ), true ) ? $puppy_args['title_tag'] : 'p';

$puppy_variant = in_array( $puppy_args['variant'], array( 'stone', 'green', 'amber', 'neutral', 'dark', 'danger' ), true ) ? $puppy_args['variant'] : 'stone';
$puppy_border  = in_array( $puppy_args['border'], array( 'bar', 'outline', 'box', 'plain' ), true ) ? $puppy_args['border'] : 'bar';

$puppy_class = implode(
	' ',
	array_filter(
		array(
			'notice',
			'notice--' . $puppy_variant,
			'notice--' . $puppy_border,
			$puppy_args['rounded'] ? 'notice--rounded' : '',
			'lg' === $puppy_args['size'] ? 'notice--lg' : '',
			$puppy_args['class'],
		)
	)
);
?>
<div class="<?php echo esc_attr( $puppy_class ); ?>" role="note">
	<?php if ( $puppy_args['icon'] ) : ?>
		<svg class="notice__icon" width="18" height="18" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true" focusable="false"><circle cx="10" cy="10" r="8"/><path d="M10 9v5M10 6.2v.1"/></svg>
	<?php endif; ?>
	<div class="notice__content">
		<?php if ( '' !== wp_strip_all_tags( $puppy_title ) ) : ?>
			<<?php echo esc_attr( $puppy_title_tag ); ?> class="notice__title notice__title--<?php echo esc_attr( 'eyebrow' === $puppy_args['title_style'] ? 'eyebrow' : 'heading' ); ?>"><?php echo wp_kses_post( $puppy_title ); ?></<?php echo esc_attr( $puppy_title_tag ); ?>>
		<?php endif; ?>
		<?php if ( $puppy_has_body ) : ?>
			<p class="notice__body">
				<?php if ( '' !== trim( wp_strip_all_tags( $puppy_label ) ) ) : ?>
					<strong class="notice__label"><?php echo wp_kses_post( $puppy_label ); ?></strong>
				<?php endif; ?>
				<?php echo wp_kses_post( $puppy_text ); ?>
			</p>
		<?php endif; ?>
		<?php if ( $puppy_items ) : ?>
			<ul class="notice__list">
				<?php foreach ( $puppy_items as $puppy_item ) : ?>
					<li class="notice__list-item"><?php echo wp_kses_post( $puppy_item ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<?php if ( $puppy_links ) : ?>
			<ul class="notice__links">
				<?php foreach ( $puppy_links as $puppy_link ) : ?>
					<li>
						<a class="link-cta" href="<?php echo esc_url( $puppy_link['url'] ); ?>"<?php echo ! empty( $puppy_link['new_tab'] ) ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $puppy_link['text'] ); ?><svg class="link-cta__icon" width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 8h10M9 4l4 4-4 4"/></svg></a>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<?php if ( $puppy_button ) : ?>
			<div class="notice__actions">
				<?php get_template_part( 'template-parts/components/button', null, $puppy_button ); ?>
			</div>
		<?php endif; ?>
	</div>
</div>
