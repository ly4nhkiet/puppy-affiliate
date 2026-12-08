<?php
/**
 * Render block puppy/compare-table (frontend).
 *
 * <div class="compare-table">
 *   <div class="compare-table__scroll" role="region" aria-label="…" tabindex="0">
 *     <table class="compare-table__table">
 *       <caption class="screen-reader-text">…</caption>
 *       <thead><tr><th scope="col" class="compare-table__corner">Feature</th>
 *         <th scope="col" class="compare-table__head [is-highlight]">[img] [badge] <span class="compare-table__name">…</span></th></tr></thead>
 *       <tbody>
 *         <tr><th scope="row">Best For</th><td class="[is-highlight]">…</td></tr>
 *         <tr class="compare-table__actions"><th scope="row">Official Offer</th><td>[button] [note / link]</td></tr>
 *       </tbody>
 *     </table>
 *   </div>
 * </div>
 * Giá trị hàng theo thứ tự cột (rows[].values[i] ↔ columns[i]). Button cần cả text và URL.
 * Markup phải khớp phần preview trong index.js. Style: src/css/blocks/compare-table.css.
 *
 * @package puppy
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (không dùng).
 * @var WP_Block $block      Block instance.
 */

$puppy_ct = wp_parse_args(
	$attributes,
	array(
		'caption'      => '',
		'featureLabel' => '',
		'showImages'   => true,
		'showActions'  => true,
		'actionLabel'  => '',
		'columns'      => array(),
		'rows'         => array(),
	)
);

$puppy_has = static function ( $value ) {
	return '' !== trim( wp_strip_all_tags( (string) $value ) );
};

$puppy_columns = array_values( array_filter( (array) $puppy_ct['columns'], 'is_array' ) );

if ( ! $puppy_columns ) {
	return;
}

$puppy_rows = array_values(
	array_filter(
		(array) $puppy_ct['rows'],
		static function ( $row ) use ( $puppy_has ) {
			return is_array( $row ) && $puppy_has( $row['label'] ?? '' );
		}
	)
);

$puppy_caption = trim( wp_strip_all_tags( (string) $puppy_ct['caption'] ) );
$puppy_caption = '' !== $puppy_caption ? $puppy_caption : __( 'Comparison table', 'puppy' );
$puppy_hl      = static function ( $column ) {
	return ! empty( $column['highlight'] ) ? ' is-highlight' : '';
};
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'compare-table' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() đã escape. ?>>
	<div class="compare-table__scroll" role="region" aria-label="<?php echo esc_attr( $puppy_caption ); ?>" tabindex="0">
		<table class="compare-table__table compare-table__table--cols-<?php echo esc_attr( (string) count( $puppy_columns ) ); ?>">
			<caption class="screen-reader-text"><?php echo esc_html( $puppy_caption ); ?></caption>
			<thead>
				<tr>
					<th scope="col" class="compare-table__corner"><?php echo wp_kses_post( (string) $puppy_ct['featureLabel'] ); ?></th>
					<?php foreach ( $puppy_columns as $puppy_column ) : ?>
						<th scope="col" class="compare-table__head<?php echo esc_attr( $puppy_hl( $puppy_column ) ); ?>">
							<?php
							$puppy_image = $puppy_ct['showImages'] ? puppy_block_item_image( $puppy_column, 'compare-table__image', '(min-width: 1024px) 18rem, 14rem' ) : '';
							echo $puppy_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- puppy_block_item_image() đã escape.

							if ( $puppy_has( $puppy_column['badge'] ?? '' ) ) {
								$puppy_badge_variant = (string) ( $puppy_column['badgeVariant'] ?? 'green' );
								if ( 'plain' === $puppy_badge_variant ) {
									echo '<span class="compare-table__tag">' . wp_kses_post( $puppy_column['badge'] ) . '</span>';
								} else {
									get_template_part(
										'template-parts/components/badge',
										null,
										array(
											'text'    => $puppy_column['badge'],
											'variant' => in_array( $puppy_badge_variant, array( 'green', 'amber', 'neutral' ), true ) ? $puppy_badge_variant : 'green',
											'class'   => 'compare-table__badge',
										)
									);
								}
							}
							?>
							<span class="compare-table__name"><?php echo wp_kses_post( (string) ( $puppy_column['title'] ?? '' ) ); ?></span>
						</th>
					<?php endforeach; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $puppy_rows as $puppy_row ) : ?>
					<?php $puppy_values = array_values( (array) ( $puppy_row['values'] ?? array() ) ); ?>
					<tr>
						<th scope="row"><?php echo wp_kses_post( $puppy_row['label'] ); ?></th>
						<?php foreach ( $puppy_columns as $puppy_index => $puppy_column ) : ?>
							<td class="<?php echo esc_attr( trim( $puppy_hl( $puppy_column ) ) ); ?>"><?php echo wp_kses_post( (string) ( $puppy_values[ $puppy_index ] ?? '' ) ); ?></td>
						<?php endforeach; ?>
					</tr>
				<?php endforeach; ?>

				<?php if ( $puppy_ct['showActions'] ) : ?>
					<tr class="compare-table__actions">
						<th scope="row"><?php echo wp_kses_post( (string) $puppy_ct['actionLabel'] ); ?></th>
						<?php foreach ( $puppy_columns as $puppy_column ) : ?>
							<td class="<?php echo esc_attr( trim( $puppy_hl( $puppy_column ) ) ); ?>">
								<?php
								$puppy_text = trim( wp_strip_all_tags( (string) ( $puppy_column['buttonText'] ?? '' ) ) );
								$puppy_url  = trim( (string) ( $puppy_column['buttonUrl'] ?? '' ) );
								if ( '' !== $puppy_text && '' !== $puppy_url ) {
									$puppy_new_tab = ! empty( $puppy_column['buttonNewTab'] );
									get_template_part(
										'template-parts/components/button',
										null,
										array(
											'text'       => $puppy_text,
											'url'        => $puppy_url,
											'variant'    => 'secondary' === ( $puppy_column['buttonVariant'] ?? '' ) ? 'white' : 'primary',
											'size'       => 'sm',
											'new_tab'    => $puppy_new_tab,
											'rel'        => ! empty( $puppy_column['buttonSponsored'] ) ? 'sponsored' : '',
											/* translators: 1: button text, 2: column (product) name. */
											'aria_label' => sprintf( __( '%1$s: %2$s', 'puppy' ), $puppy_text, trim( wp_strip_all_tags( (string) ( $puppy_column['title'] ?? '' ) ) ) ) . ( $puppy_new_tab ? ' ' . __( '(opens in a new tab)', 'puppy' ) : '' ),
										)
									);
								}

								$puppy_note     = trim( wp_strip_all_tags( (string) ( $puppy_column['noteText'] ?? '' ) ) );
								$puppy_note_url = trim( (string) ( $puppy_column['noteUrl'] ?? '' ) );
								if ( '' !== $puppy_note ) :
									if ( '' !== $puppy_note_url ) :
										?>
										<a class="compare-table__note compare-table__note--link" href="<?php echo esc_url( $puppy_note_url ); ?>"><?php echo esc_html( $puppy_note ); ?> <span aria-hidden="true">→</span></a>
									<?php else : ?>
										<span class="compare-table__note"><?php echo esc_html( $puppy_note ); ?></span>
										<?php
									endif;
								endif;
								?>
							</td>
						<?php endforeach; ?>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>
