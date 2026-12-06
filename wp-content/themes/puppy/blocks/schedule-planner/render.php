<?php
/**
 * Render block puppy/schedule-planner (frontend).
 *
 * Bên trái: form (tuổi, số bữa, giờ dậy, giờ ngủ). Bên phải: danh sách mốc giờ mẫu (nhập trong editor).
 * Khi bấm nút, src/js/components/schedule-planner.js tính lịch bằng engine
 * (src/js/lib/potty-engine) và thay danh sách mẫu bằng mốc giờ thật.
 * Markup phải khớp với phần preview trong index.js.
 *
 * @package puppy
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (không dùng).
 * @var WP_Block $block      Block instance.
 */

$puppy_plan = wp_parse_args(
	$attributes,
	array(
		'headingLevel'       => 2,
		'showBadge'          => true,
		'badge'              => '',
		'showHeading'        => true,
		'heading'            => '',
		'showDescription'    => true,
		'description'        => '',
		'ageLabel'           => '',
		'mealsLabel'         => '',
		'wakeLabel'          => '',
		'bedLabel'           => '',
		'buttonText'         => '',
		'showNote'           => true,
		'note'               => '',
		'defaultAge'         => 8,
		'defaultMeals'       => 3,
		'defaultWake'        => '07:00',
		'defaultBed'         => '22:00',
		'pottyLocation'      => 'outdoor',
		'resultTitle'        => '',
		'resultTitleUpdated' => '',
		'showResultBadge'    => true,
		'resultBadge'        => '',
		'showCallout'        => true,
		'calloutLabel'       => '',
		'calloutText'        => '',
		'items'              => array(),
	)
);

$puppy_age_options  = array( 8, 9, 10, 11, 12, 14, 16, 20, 24, 28, 32 );
$puppy_meal_options = array( 2, 3, 4 );

$puppy_age   = in_array( (int) $puppy_plan['defaultAge'], $puppy_age_options, true ) ? (int) $puppy_plan['defaultAge'] : 8;
$puppy_meals = in_array( (int) $puppy_plan['defaultMeals'], $puppy_meal_options, true ) ? (int) $puppy_plan['defaultMeals'] : 3;
$puppy_wake  = preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', (string) $puppy_plan['defaultWake'] ) ? $puppy_plan['defaultWake'] : '07:00';
$puppy_bed   = preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', (string) $puppy_plan['defaultBed'] ) ? $puppy_plan['defaultBed'] : '22:00';
$puppy_loc   = in_array( $puppy_plan['pottyLocation'], array( 'outdoor', 'indoor', 'both' ), true ) ? $puppy_plan['pottyLocation'] : 'outdoor';

$puppy_heading_tag = 3 === (int) $puppy_plan['headingLevel'] ? 'h3' : 'h2';
$puppy_result_tag  = 'h2' === $puppy_heading_tag ? 'h3' : 'h4';

$puppy_items = array_values(
	array_filter(
		(array) $puppy_plan['items'],
		static function ( $item ) {
			return is_array( $item ) && '' !== trim( wp_strip_all_tags( ( $item['time'] ?? '' ) . ( $item['text'] ?? '' ) ) );
		}
	)
);

$puppy_uid = wp_unique_id( 'schedule-' );

/*
 * Chuỗi cho phần nội dung JS sinh ra sau khi bấm nút (dịch được qua text domain `puppy`).
 * %s / %1$s… được thay trong JS.
 */
$puppy_strings = array(
	/* translators: 1: tuần đầu, 2: tuần cuối của nhóm tuổi. */
	'badge'         => __( '%1$s – %2$s Weeks', 'puppy' ),
	/* translators: 1: số phút tối thiểu, 2: số phút tối đa, 3: số phút sau bữa ăn. */
	'callout'       => __( '%1$s – %2$s minutes awake, plus within %3$s minutes after every meal, drink, or nap.', 'puppy' ),
	/* translators: 1: tuổi (tuần), 2: giờ dậy, 3: giờ ngủ. */
	'note'          => __( 'Showing checkpoints for a %1$s-week puppy, %2$s – %3$s.', 'puppy' ),
	'wake'          => array(
		'outdoor' => __( 'Wake up & carry straight outside before making coffee', 'puppy' ),
		'indoor'  => __( 'Wake up & go straight to the potty pad before making coffee', 'puppy' ),
		'both'    => __( 'Wake up & go straight to the potty spot before making coffee', 'puppy' ),
	),
	/* translators: 1: tên bữa ăn, 2: nơi đi vệ sinh, 3: số phút. */
	'meal'          => __( '%1$s & water, followed by %2$s break (+%3$s min)', 'puppy' ),
	'nap'           => array(
		'outdoor' => __( 'Wake from crate nap & calm leash potty trip', 'puppy' ),
		'indoor'  => __( 'Wake from crate nap & calm visit to the potty pad', 'puppy' ),
		'both'    => __( 'Wake from crate nap & calm potty trip', 'puppy' ),
	),
	'bedtime'       => __( 'Quiet, low-light last call before overnight crate sleep', 'puppy' ),
	'place'         => array(
		'outdoor' => __( 'outdoor', 'puppy' ),
		'indoor'  => __( 'pad', 'puppy' ),
		'both'    => __( 'potty', 'puppy' ),
	),
	'mealNames'     => array(
		__( 'Breakfast', 'puppy' ),
		__( 'Midday lunch', 'puppy' ),
		__( 'Dinner', 'puppy' ),
	),
	'mealNames4'    => array(
		__( 'Breakfast', 'puppy' ),
		__( 'Late-morning meal', 'puppy' ),
		__( 'Afternoon meal', 'puppy' ),
		__( 'Dinner', 'puppy' ),
	),
	'tagWake'       => __( 'Wake Trigger', 'puppy' ),
	/* translators: %s: số thứ tự bữa ăn. */
	'tagMeal'       => __( 'Meal %s', 'puppy' ),
	'tagNap'        => __( 'Post-Nap', 'puppy' ),
	'tagBedtime'    => __( 'Bedtime', 'puppy' ),
	'errorTitle'    => __( 'Quick fix needed:', 'puppy' ),
	'errorOrder'    => __( 'Bedtime must be later than wake-up time.', 'puppy' ),
	'errorShort'    => __( 'Keep at least 6 hours between wake-up time and bedtime.', 'puppy' ),
	'errorLong'     => __( 'The awake window can’t be longer than 19 hours — puppies need a full night’s rest.', 'puppy' ),
	'errorTime'     => __( 'Please enter both a wake-up time and a bedtime.', 'puppy' ),
	'errorGeneric'  => __( 'We couldn’t build a schedule from these values. Please adjust and try again.', 'puppy' ),
	'resultUpdated' => wp_strip_all_tags( $puppy_plan['resultTitleUpdated'] ),
);

$puppy_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'block-section schedule-planner',
		'style' => puppy_block_section_style( $puppy_plan, 'paper-stone' ),
	)
);

$puppy_field_id = static function ( $name ) use ( $puppy_uid ) {
	return $puppy_uid . '-' . $name;
};
?>
<section <?php echo $puppy_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() đã escape. ?>>
	<div class="site-container">
		<div
			class="schedule-planner__card"
			data-schedule-planner
			data-location="<?php echo esc_attr( $puppy_loc ); ?>"
			data-strings="<?php echo esc_attr( wp_json_encode( $puppy_strings ) ); ?>"
		>
			<div class="schedule-planner__form-col">
				<?php if ( $puppy_plan['showBadge'] && '' !== trim( wp_strip_all_tags( $puppy_plan['badge'] ) ) ) : ?>
					<span class="badge schedule-planner__badge"><?php echo wp_kses_post( $puppy_plan['badge'] ); ?></span>
				<?php endif; ?>

				<?php if ( $puppy_plan['showHeading'] && '' !== trim( wp_strip_all_tags( $puppy_plan['heading'] ) ) ) : ?>
					<<?php echo esc_html( $puppy_heading_tag ); ?> class="schedule-planner__title"><?php echo wp_kses_post( $puppy_plan['heading'] ); ?></<?php echo esc_html( $puppy_heading_tag ); ?>>
				<?php endif; ?>

				<?php if ( $puppy_plan['showDescription'] && '' !== trim( wp_strip_all_tags( $puppy_plan['description'] ) ) ) : ?>
					<p class="schedule-planner__desc"><?php echo wp_kses_post( $puppy_plan['description'] ); ?></p>
				<?php endif; ?>

				<form class="schedule-planner__form" data-schedule-form novalidate>
					<div class="field-grid">
						<div class="field">
							<label class="field__label" for="<?php echo esc_attr( $puppy_field_id( 'age' ) ); ?>"><?php echo wp_kses_post( $puppy_plan['ageLabel'] ); ?></label>
							<div class="field__select">
								<select class="field__control" id="<?php echo esc_attr( $puppy_field_id( 'age' ) ); ?>" name="age" data-schedule-age>
									<?php foreach ( $puppy_age_options as $puppy_option ) : ?>
										<option value="<?php echo esc_attr( (string) $puppy_option ); ?>" <?php selected( $puppy_age, $puppy_option ); ?>>
											<?php
											/* translators: %d: số tuần tuổi. */
											echo esc_html( sprintf( _n( '%d week', '%d weeks', $puppy_option, 'puppy' ), $puppy_option ) );
											?>
										</option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>

						<div class="field">
							<label class="field__label" for="<?php echo esc_attr( $puppy_field_id( 'meals' ) ); ?>"><?php echo wp_kses_post( $puppy_plan['mealsLabel'] ); ?></label>
							<div class="field__select">
								<select class="field__control" id="<?php echo esc_attr( $puppy_field_id( 'meals' ) ); ?>" name="meals" data-schedule-meals>
									<?php foreach ( $puppy_meal_options as $puppy_option ) : ?>
										<option value="<?php echo esc_attr( (string) $puppy_option ); ?>" <?php selected( $puppy_meals, $puppy_option ); ?>>
											<?php
											/* translators: %d: số bữa ăn mỗi ngày. */
											echo esc_html( sprintf( _n( '%d meal', '%d meals', $puppy_option, 'puppy' ), $puppy_option ) );
											?>
										</option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>

						<div class="field">
							<label class="field__label" for="<?php echo esc_attr( $puppy_field_id( 'wake' ) ); ?>"><?php echo wp_kses_post( $puppy_plan['wakeLabel'] ); ?></label>
							<input class="field__control" type="time" id="<?php echo esc_attr( $puppy_field_id( 'wake' ) ); ?>" name="wake" value="<?php echo esc_attr( $puppy_wake ); ?>" required data-schedule-wake>
						</div>

						<div class="field">
							<label class="field__label" for="<?php echo esc_attr( $puppy_field_id( 'bed' ) ); ?>"><?php echo wp_kses_post( $puppy_plan['bedLabel'] ); ?></label>
							<input class="field__control" type="time" id="<?php echo esc_attr( $puppy_field_id( 'bed' ) ); ?>" name="bed" value="<?php echo esc_attr( $puppy_bed ); ?>" required data-schedule-bed>
						</div>
					</div>

					<div class="form-error-box schedule-planner__errors" id="<?php echo esc_attr( $puppy_field_id( 'errors' ) ); ?>" data-schedule-errors hidden></div>

					<?php if ( '' !== trim( wp_strip_all_tags( $puppy_plan['buttonText'] ) ) ) : ?>
						<button type="submit" class="btn btn-primary btn-md schedule-planner__submit"><?php echo wp_kses_post( $puppy_plan['buttonText'] ); ?></button>
					<?php endif; ?>
				</form>

				<?php if ( $puppy_plan['showNote'] ) : ?>
					<p class="schedule-planner__note" role="status" data-schedule-note><?php echo wp_kses_post( $puppy_plan['note'] ); ?></p>
				<?php endif; ?>
			</div>

			<div class="schedule-planner__result-col">
				<div class="schedule-planner__result-head">
					<<?php echo esc_html( $puppy_result_tag ); ?> class="schedule-planner__result-title" data-schedule-title><?php echo wp_kses_post( $puppy_plan['resultTitle'] ); ?></<?php echo esc_html( $puppy_result_tag ); ?>>
					<?php if ( $puppy_plan['showResultBadge'] && '' !== trim( wp_strip_all_tags( $puppy_plan['resultBadge'] ) ) ) : ?>
						<span class="badge schedule-planner__result-badge" data-schedule-badge><?php echo wp_kses_post( $puppy_plan['resultBadge'] ); ?></span>
					<?php endif; ?>
				</div>

				<?php if ( $puppy_plan['showCallout'] ) : ?>
					<p class="schedule-planner__callout">
						<?php if ( '' !== trim( wp_strip_all_tags( $puppy_plan['calloutLabel'] ) ) ) : ?>
							<strong><?php echo wp_kses_post( $puppy_plan['calloutLabel'] ); ?></strong>
						<?php endif; ?>
						<span data-schedule-callout><?php echo wp_kses_post( $puppy_plan['calloutText'] ); ?></span>
					</p>
				<?php endif; ?>

				<ol class="schedule-planner__list" data-schedule-list>
					<?php foreach ( $puppy_items as $puppy_item ) : ?>
						<li class="schedule-planner__row">
							<span class="schedule-planner__time"><?php echo wp_kses_post( $puppy_item['time'] ?? '' ); ?></span>
							<span class="schedule-planner__text"><?php echo wp_kses_post( $puppy_item['text'] ?? '' ); ?></span>
							<?php if ( ! empty( $puppy_item['tag'] ) ) : ?>
								<span class="schedule-planner__tag"><?php echo wp_kses_post( $puppy_item['tag'] ); ?></span>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ol>
			</div>
		</div>
	</div>
</section>
