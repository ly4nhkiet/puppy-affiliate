<?php
/**
 * Render block puppy/faq (frontend).
 *
 * Accordion dùng thẻ <details>/<summary> gốc của trình duyệt: không cần JS, dùng được bằng
 * bàn phím (Enter / Space), trình đọc màn hình đọc đúng trạng thái mở / đóng.
 * - Chỉ mở một câu một lúc: các <details> cùng thuộc tính `name` (trình duyệt cũ bỏ qua → mở được nhiều câu).
 * - Dữ liệu FAQPage (schema.org JSON-LD) in kèm nếu bật `showSchema`.
 * Markup phải khớp với phần preview trong index.js.
 *
 * @package puppy
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (không dùng).
 * @var WP_Block $block      Block instance.
 */

$puppy_faq = wp_parse_args(
	$attributes,
	array(
		'variant'       => 'default',
		'showLabel'     => false,
		'openFirst'     => true,
		'allowMultiple' => false,
		'showSchema'    => true,
		'questionLevel' => 3,
		'items'         => array(),
	)
);

$puppy_has_text = static function ( $value ) {
	return '' !== trim( wp_strip_all_tags( (string) $value ) );
};

// Chỉ giữ câu có cả câu hỏi lẫn câu trả lời.
$puppy_items = array_values(
	array_filter(
		(array) $puppy_faq['items'],
		static function ( $item ) use ( $puppy_has_text ) {
			return is_array( $item ) && $puppy_has_text( $item['question'] ?? '' ) && $puppy_has_text( $item['answer'] ?? '' );
		}
	)
);

if ( ! $puppy_items ) {
	return;
}

$puppy_uid   = wp_unique_id( 'puppy-faq-' );
$puppy_q_tag = in_array( (int) $puppy_faq['questionLevel'], array( 2, 3, 4 ), true ) ? 'h' . (int) $puppy_faq['questionLevel'] : 'h3';

$puppy_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'block-section faq' . ( 'boxed' === $puppy_faq['variant'] ? ' faq--boxed' : '' ),
		'style' => puppy_block_section_style( $puppy_faq ),
	)
);
?>
<section <?php echo $puppy_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() đã escape. ?>>
	<div class="site-container">
		<div class="faq__list">
			<?php foreach ( $puppy_items as $puppy_index => $puppy_item ) : ?>
				<details
					class="faq__item"
					<?php if ( ! $puppy_faq['allowMultiple'] ) : ?>
						name="<?php echo esc_attr( $puppy_uid ); ?>"
					<?php endif; ?>
					<?php if ( $puppy_faq['openFirst'] && 0 === $puppy_index ) : ?>
						open
					<?php endif; ?>
				>
					<summary class="faq__summary">
						<?php $puppy_label = $puppy_faq['showLabel'] ? trim( (string) ( $puppy_item['label'] ?? '' ) ) : ''; ?>
						<<?php echo esc_html( $puppy_q_tag ); ?> class="faq__question">
							<?php if ( '' !== wp_strip_all_tags( $puppy_label ) ) : ?>
								<span class="faq__label"><?php echo wp_kses_post( $puppy_label ); ?></span>
							<?php endif; ?>
							<span class="faq__question-text"><?php echo wp_kses_post( $puppy_item['question'] ); ?></span>
						</<?php echo esc_html( $puppy_q_tag ); ?>>
						<span class="faq__icon" aria-hidden="true">
							<svg width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" focusable="false"><path class="faq__icon-v" d="M6 1.5v9"/><path d="M1.5 6h9"/></svg>
						</span>
					</summary>
					<div class="faq__answer">
						<p><?php echo wp_kses_post( $puppy_item['answer'] ); ?></p>
					</div>
				</details>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
	if ( $puppy_faq['showSchema'] ) :
		$puppy_schema = array(
			'@context'   => 'https://schema.org',
			'@type'      => 'FAQPage',
			'mainEntity' => array_map(
				static function ( $item ) {
					return array(
						'@type'          => 'Question',
						'name'           => trim( wp_strip_all_tags( $item['question'] ) ),
						'acceptedAnswer' => array(
							'@type' => 'Answer',
							'text'  => trim( wp_strip_all_tags( $item['answer'] ) ),
						),
					);
				},
				$puppy_items
			),
		);
		?>
		<script type="application/ld+json"><?php echo wp_json_encode( $puppy_schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ); ?></script>
	<?php endif; ?>
</section>
