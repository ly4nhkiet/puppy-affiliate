<?php
/**
 * Rendering, assets and shortcode.
 *
 * Every output goes through render_config( $config ): a config array shaped like
 * PPSG_Forms::defaults() (layout + defaults + texts). Sources:
 * - a Schedule Form: render_form( $id ) — block "Puppy Schedule Form", `[puppy_potty_schedule id="123"]`;
 * - legacy shortcode `[puppy_potty_schedule mode="compact|full|page"]` (no id): built-in texts + Settings;
 * - legacy theme block `puppy/schedule-planner` (see PPSG_Blocks).
 *
 * @package puppy-potty-schedule
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PPSG_Schedule_Plugin.
 */
final class PPSG_Schedule_Plugin {

	/**
	 * Counter used to assign collision-free DOM IDs when several schedules appear on one page.
	 *
	 * @var int
	 */
	private static $instance_counter = 0;

	/**
	 * Boot plugin hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_assets' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue_in_head' ) );
		add_filter( 'script_loader_tag', array( __CLASS__, 'module_script_tag' ), 10, 2 );
		add_shortcode( 'puppy_potty_schedule', array( __CLASS__, 'render_shortcode' ) );
		add_shortcode( 'puppy_potty_schedule_compact', array( __CLASS__, 'render_compact_alias' ) );
	}

	/**
	 * Global settings (Puppy Schedule → Settings) with defaults.
	 *
	 * @return array
	 */
	public static function get_options() {
		$defaults = array(
			'default_detail_url' => '',
			'default_print_url'  => '',
			'default_age_weeks'  => 10,
			'load_google_fonts'  => 1,
		);
		$saved    = get_option( 'ppsg_settings', array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, $defaults );
	}

	/**
	 * Whether to load Fraunces / Plus Jakarta Sans from Google Fonts.
	 * Themes that self-host the fonts return false: add_filter( 'ppsg_load_google_fonts', '__return_false' ).
	 *
	 * @return bool
	 */
	public static function load_google_fonts() {
		$options = self::get_options();
		return (bool) apply_filters( 'ppsg_load_google_fonts', ! empty( $options['load_google_fonts'] ) );
	}

	// Assets.

	/**
	 * Register CSS/JS (on `init`, so the block editor can use the style handle as editorStyle).
	 */
	public static function register_assets() {
		$deps = array();

		if ( self::load_google_fonts() ) {
			wp_register_style(
				'ppsg-google-fonts',
				'https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,SOFT,wght@0,9..144,50,600;1,9..144,50,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap',
				array(),
				null // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Google Fonts URL.
			);
			$deps[] = 'ppsg-google-fonts';
		}

		wp_register_style( 'ppsg-plugin-styles', PPSG_PLUGIN_URL . 'assets/css/ppsg-plugin.css', $deps, PPSG_VERSION );

		// Compact / full / page layouts (engine bundled in).
		wp_register_script( 'ppsg-frontend-script', PPSG_PLUGIN_URL . 'assets/js/ppsg-frontend.js', array(), PPSG_VERSION, true );

		// Checkpoints layout: ES module importing assets/engine/ (printed with type="module").
		wp_register_script( 'ppsg-checkpoints-script', PPSG_PLUGIN_URL . 'assets/js/ppsg-checkpoints.js', array(), PPSG_VERSION, true );
	}

	/**
	 * Print the checkpoints script as an ES module.
	 *
	 * @param string $tag    Script tag.
	 * @param string $handle Handle.
	 * @return string
	 */
	public static function module_script_tag( $tag, $handle ) {
		if ( 'ppsg-checkpoints-script' !== $handle ) {
			return $tag;
		}
		return (string) preg_replace( '/<script(?![^>]*\btype=)/', '<script type="module"', $tag, 1 );
	}

	/**
	 * Load the stylesheet in <head> when the current post contains a schedule (avoids a flash of unstyled content).
	 * Scripts are enqueued while rendering (footer).
	 */
	public static function maybe_enqueue_in_head() {
		$post = get_post();
		if ( ! is_singular() || ! $post instanceof WP_Post ) {
			return;
		}

		$content = $post->post_content;
		if (
			has_shortcode( $content, 'puppy_potty_schedule' ) ||
			has_shortcode( $content, 'puppy_potty_schedule_compact' ) ||
			has_block( 'ppsg/schedule-form', $post ) ||
			has_block( 'puppy/schedule-planner', $post )
		) {
			wp_enqueue_style( 'ppsg-plugin-styles' );
		}
	}

	/**
	 * Enqueue the assets a layout needs (safe to call while rendering).
	 *
	 * @param string $layout Layout.
	 */
	private static function enqueue_for_layout( $layout ) {
		wp_enqueue_style( 'ppsg-plugin-styles' );
		wp_enqueue_script( 'checkpoints' === $layout ? 'ppsg-checkpoints-script' : 'ppsg-frontend-script' );
	}

	// Public render API.

	/**
	 * Render a published Schedule Form.
	 *
	 * @param int   $form_id Form post ID.
	 * @param array $args    Optional: `class` (extra classes on the root element).
	 * @return string Empty string when the form does not exist or is not published.
	 */
	public static function render_form( $form_id, $args = array() ) {
		$config = PPSG_Forms::get_config( $form_id );
		if ( null === $config || 'publish' !== get_post_status( $form_id ) ) {
			return '';
		}
		return self::render_config( $config, $args );
	}

	/**
	 * Render from a config array.
	 *
	 * @param array $config Config (see PPSG_Forms::defaults()).
	 * @param array $args   Optional: `class`.
	 * @return string
	 */
	public static function render_config( $config, $args = array() ) {
		$config  = PPSG_Forms::sanitize( wp_parse_args( (array) $config, PPSG_Forms::defaults() ) );
		$args    = wp_parse_args( $args, array( 'class' => '' ) );
		$options = self::get_options();

		if ( '' === $config['detail_url'] ) {
			$config['detail_url'] = (string) $options['default_detail_url'];
		}
		if ( '' === $config['print_url'] ) {
			$config['print_url'] = (string) $options['default_print_url'];
		}

		self::enqueue_for_layout( $config['layout'] );
		++self::$instance_counter;
		$uid = (string) self::$instance_counter;

		$classes = trim( 'ppsg-wp-root ' . implode( ' ', array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) $args['class'] ) ) ) );

		switch ( $config['layout'] ) {
			case 'compact':
				return self::render_compact_markup( $uid, $config, $classes );
			case 'checkpoints':
				return self::render_checkpoints_markup( $uid, $config, $classes . ' ppsg-cp-root' );
			default:
				return self::render_full_markup( $uid, $config, $classes );
		}
	}

	// Shortcode.

	/**
	 * Shortcode alias `[puppy_potty_schedule_compact]`.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_compact_alias( $atts ) {
		$atts         = is_array( $atts ) ? $atts : array();
		$atts['mode'] = 'compact';
		return self::render_shortcode( $atts );
	}

	/**
	 * `[puppy_potty_schedule]` shortcode.
	 *
	 * - id:    Schedule Form ID (Puppy Schedule → Schedule Forms). When set, the other attributes are ignored.
	 * - class: Extra CSS classes.
	 * Legacy (no id):
	 * - mode: "full" (default) | "compact" | "page"
	 * - detail_url / print_url / age: override the global Settings.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_shortcode( $atts ) {
		$options = self::get_options();
		$atts    = shortcode_atts(
			array(
				'id'         => 0,
				'class'      => '',
				'mode'       => 'full',
				'detail_url' => $options['default_detail_url'],
				'print_url'  => $options['default_print_url'],
				'age'        => $options['default_age_weeks'],
			),
			$atts,
			'puppy_potty_schedule'
		);

		if ( absint( $atts['id'] ) ) {
			return self::render_form( absint( $atts['id'] ), array( 'class' => $atts['class'] ) );
		}

		$mode = strtolower( trim( (string) $atts['mode'] ) );
		if ( ! in_array( $mode, array( 'compact', 'full', 'page' ), true ) ) {
			$mode = 'full';
		}

		// Same output as plugin 1.0: built-in texts, 6:30 AM – 9:30 PM.
		$config = array_merge(
			PPSG_Forms::defaults(),
			array(
				'layout'       => $mode,
				'default_age'  => max( 8, min( 32, absint( $atts['age'] ) ) ),
				'default_wake' => '06:30',
				'default_bed'  => '21:30',
				'detail_url'   => (string) $atts['detail_url'],
				'print_url'    => (string) $atts['print_url'],
			)
		);

		return self::render_config( $config, array( 'class' => $atts['class'] ) );
	}

	// Markup helpers.

	/**
	 * "07:30" → "7:30 AM".
	 *
	 * @param string $hhmm 24h time.
	 * @return string
	 */
	private static function clock_12h( $hhmm ) {
		list( $h, $m ) = array_map( 'intval', explode( ':', $hhmm ) );
		return sprintf( '%d:%02d %s', 0 === $h % 12 ? 12 : $h % 12, $m, $h >= 12 ? 'PM' : 'AM' );
	}

	/**
	 * Print <option>s, adding the selected value when it is not in the list.
	 *
	 * @param array  $options     value => label.
	 * @param string $selected    Selected value.
	 * @param string $extra_label Label for an added value.
	 */
	private static function print_options( $options, $selected, $extra_label = '' ) {
		$selected = (string) $selected;
		if ( '' !== $selected && ! array_key_exists( $selected, $options ) ) {
			$options[ $selected ] = '' !== $extra_label ? $extra_label : $selected;
		}
		foreach ( $options as $value => $label ) {
			printf(
				'<option value="%1$s" %2$s>%3$s</option>',
				esc_attr( (string) $value ),
				selected( $selected, (string) $value, false ),
				esc_html( $label )
			);
		}
	}

	/**
	 * Shared data-* attributes with the form defaults (read by the frontend scripts).
	 *
	 * @param string $uid    Instance ID.
	 * @param array  $config Config.
	 * @return string
	 */
	private static function data_attributes( $uid, $config ) {
		return sprintf(
			'data-instance-id="%1$s" data-mode="%2$s" data-default-age="%3$s" data-default-meals="%4$s" data-default-wake="%5$s" data-default-bed="%6$s" data-default-location="%7$s"',
			esc_attr( $uid ),
			esc_attr( $config['layout'] ),
			esc_attr( (string) $config['default_age'] ),
			esc_attr( (string) $config['default_meals'] ),
			esc_attr( $config['default_wake'] ),
			esc_attr( $config['default_bed'] ),
			esc_attr( $config['potty_location'] )
		);
	}

	/**
	 * Echo inline-HTML text.
	 *
	 * @param string $text Text.
	 */
	private static function inline( $text ) {
		echo wp_kses( (string) $text, PPSG_Forms::inline_tags() );
	}

	// Layout: checkpoints.

	/**
	 * Form (age / meals / wake-up / bedtime) + key checkpoints. JS: assets/js/ppsg-checkpoints.js.
	 *
	 * @param string $uid     Instance ID.
	 * @param array  $c       Config.
	 * @param string $classes Root classes.
	 * @return string
	 */
	private static function render_checkpoints_markup( $uid, $c, $classes ) {
		$id         = 'ppsg_' . $uid . '_cp_';
		$heading    = '3' === (string) $c['heading_level'] ? 'h3' : 'h2';
		$result_tag = 'h2' === $heading ? 'h3' : 'h4';

		$ages = array();
		foreach ( PPSG_Forms::CHECKPOINT_AGES as $weeks ) {
			/* translators: %d: puppy age in weeks. */
			$ages[ (string) $weeks ] = sprintf( _n( '%d week', '%d weeks', $weeks, 'puppy-potty-schedule' ), $weeks );
		}
		$meals = array();
		foreach ( array( 2, 3, 4 ) as $count ) {
			/* translators: %d: meals per day. */
			$meals[ (string) $count ] = sprintf( _n( '%d meal', '%d meals', $count, 'puppy-potty-schedule' ), $count );
		}

		// Strings for the content the script writes after the button is pressed (%s / %1$s… replaced in JS).
		$strings = array(
			/* translators: 1: first week, 2: last week of the age group. */
			'badge'         => __( '%1$s – %2$s Weeks', 'puppy-potty-schedule' ),
			/* translators: 1: min minutes, 2: max minutes, 3: minutes after meals. */
			'callout'       => __( '%1$s – %2$s minutes awake, plus within %3$s minutes after every meal, drink, or nap.', 'puppy-potty-schedule' ),
			/* translators: 1: age (weeks), 2: wake-up time, 3: bedtime. */
			'note'          => __( 'Showing checkpoints for a %1$s-week puppy, %2$s – %3$s.', 'puppy-potty-schedule' ),
			'wake'          => array(
				'outdoor' => __( 'Wake up & carry straight outside before making coffee', 'puppy-potty-schedule' ),
				'indoor'  => __( 'Wake up & go straight to the potty pad before making coffee', 'puppy-potty-schedule' ),
				'both'    => __( 'Wake up & go straight to the potty spot before making coffee', 'puppy-potty-schedule' ),
			),
			/* translators: 1: meal name, 2: potty place, 3: minutes. */
			'meal'          => __( '%1$s & water, followed by %2$s break (+%3$s min)', 'puppy-potty-schedule' ),
			'nap'           => array(
				'outdoor' => __( 'Wake from crate nap & calm leash potty trip', 'puppy-potty-schedule' ),
				'indoor'  => __( 'Wake from crate nap & calm visit to the potty pad', 'puppy-potty-schedule' ),
				'both'    => __( 'Wake from crate nap & calm potty trip', 'puppy-potty-schedule' ),
			),
			'bedtime'       => __( 'Quiet, low-light last call before overnight crate sleep', 'puppy-potty-schedule' ),
			'place'         => array(
				'outdoor' => __( 'outdoor', 'puppy-potty-schedule' ),
				'indoor'  => __( 'pad', 'puppy-potty-schedule' ),
				'both'    => __( 'potty', 'puppy-potty-schedule' ),
			),
			'mealNames'     => array(
				__( 'Breakfast', 'puppy-potty-schedule' ),
				__( 'Midday lunch', 'puppy-potty-schedule' ),
				__( 'Dinner', 'puppy-potty-schedule' ),
			),
			'mealNames4'    => array(
				__( 'Breakfast', 'puppy-potty-schedule' ),
				__( 'Late-morning meal', 'puppy-potty-schedule' ),
				__( 'Afternoon meal', 'puppy-potty-schedule' ),
				__( 'Dinner', 'puppy-potty-schedule' ),
			),
			'tagWake'       => __( 'Wake Trigger', 'puppy-potty-schedule' ),
			/* translators: %s: meal number. */
			'tagMeal'       => __( 'Meal %s', 'puppy-potty-schedule' ),
			'tagNap'        => __( 'Post-Nap', 'puppy-potty-schedule' ),
			'tagBedtime'    => __( 'Bedtime', 'puppy-potty-schedule' ),
			'errorTitle'    => __( 'Quick fix needed:', 'puppy-potty-schedule' ),
			'errorOrder'    => __( 'Bedtime must be later than wake-up time.', 'puppy-potty-schedule' ),
			'errorShort'    => __( 'Keep at least 6 hours between wake-up time and bedtime.', 'puppy-potty-schedule' ),
			'errorLong'     => __( 'The awake window can’t be longer than 19 hours — puppies need a full night’s rest.', 'puppy-potty-schedule' ),
			'errorTime'     => __( 'Please enter both a wake-up time and a bedtime.', 'puppy-potty-schedule' ),
			'errorGeneric'  => __( 'We couldn’t build a schedule from these values. Please adjust and try again.', 'puppy-potty-schedule' ),
			'resultUpdated' => wp_strip_all_tags( $c['result_title_updated'] ),
		);

		ob_start();
		?>
		<div class="<?php echo esc_attr( $classes ); ?>"
			<?php echo self::data_attributes( $uid, $c ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in data_attributes(). ?>
			data-location="<?php echo esc_attr( $c['potty_location'] ); ?>"
			data-strings="<?php echo esc_attr( wp_json_encode( $strings ) ); ?>">
			<div class="ppsg-cp">
				<div class="ppsg-cp__form-col">
					<?php if ( '' !== $c['badge'] ) : ?>
						<span class="ppsg-tag"><?php echo esc_html( $c['badge'] ); ?></span>
					<?php endif; ?>

					<?php if ( '' !== $c['heading'] ) : ?>
						<<?php echo esc_html( $heading ); ?> class="ppsg-cp__title"><?php self::inline( $c['heading'] ); ?></<?php echo esc_html( $heading ); ?>>
					<?php endif; ?>

					<?php if ( '' !== $c['description'] ) : ?>
						<p class="ppsg-cp__desc"><?php self::inline( $c['description'] ); ?></p>
					<?php endif; ?>

					<form class="ppsg-cp__form" data-ppsg-cp="form" novalidate>
						<div class="ppsg-cp__fields">
							<div class="ppsg-field">
								<label class="ppsg-label" for="<?php echo esc_attr( $id . 'age' ); ?>"><?php echo esc_html( $c['age_label'] ); ?></label>
								<select class="ppsg-select" id="<?php echo esc_attr( $id . 'age' ); ?>" name="age" data-ppsg-cp="age">
									<?php
									/* translators: %d: puppy age in weeks. */
									self::print_options( $ages, (string) $c['default_age'], sprintf( __( '%d weeks', 'puppy-potty-schedule' ), $c['default_age'] ) );
									?>
								</select>
							</div>

							<div class="ppsg-field">
								<label class="ppsg-label" for="<?php echo esc_attr( $id . 'meals' ); ?>"><?php echo esc_html( $c['meals_label'] ); ?></label>
								<select class="ppsg-select" id="<?php echo esc_attr( $id . 'meals' ); ?>" name="meals" data-ppsg-cp="meals">
									<?php self::print_options( $meals, (string) $c['default_meals'] ); ?>
								</select>
							</div>

							<div class="ppsg-field">
								<label class="ppsg-label" for="<?php echo esc_attr( $id . 'wake' ); ?>"><?php echo esc_html( $c['wake_label'] ); ?></label>
								<input class="ppsg-input" type="time" id="<?php echo esc_attr( $id . 'wake' ); ?>" name="wake" value="<?php echo esc_attr( $c['default_wake'] ); ?>" required data-ppsg-cp="wake">
							</div>

							<div class="ppsg-field">
								<label class="ppsg-label" for="<?php echo esc_attr( $id . 'bed' ); ?>"><?php echo esc_html( $c['bed_label'] ); ?></label>
								<input class="ppsg-input" type="time" id="<?php echo esc_attr( $id . 'bed' ); ?>" name="bed" value="<?php echo esc_attr( $c['default_bed'] ); ?>" required data-ppsg-cp="bed">
							</div>
						</div>

						<div class="ppsg-error-box" id="<?php echo esc_attr( $id . 'errors' ); ?>" data-ppsg-cp="errors"></div>

						<?php if ( '' !== $c['button_text'] ) : ?>
							<button type="submit" class="ppsg-btn-primary ppsg-cp__submit"><?php echo esc_html( $c['button_text'] ); ?></button>
						<?php endif; ?>
					</form>

					<?php if ( '' !== $c['note'] ) : ?>
						<p class="ppsg-cp__note" role="status" data-ppsg-cp="note"><?php self::inline( $c['note'] ); ?></p>
					<?php endif; ?>
				</div>

				<div class="ppsg-cp__result-col">
					<div class="ppsg-cp__result-head">
						<<?php echo esc_html( $result_tag ); ?> class="ppsg-cp__result-title" data-ppsg-cp="title"><?php echo esc_html( $c['result_title'] ); ?></<?php echo esc_html( $result_tag ); ?>>
						<?php if ( '' !== $c['result_badge'] ) : ?>
							<span class="ppsg-tag" data-ppsg-cp="badge"><?php echo esc_html( $c['result_badge'] ); ?></span>
						<?php endif; ?>
					</div>

					<?php if ( '' !== $c['callout_label'] || '' !== $c['callout_text'] ) : ?>
						<p class="ppsg-callout">
							<?php if ( '' !== $c['callout_label'] ) : ?>
								<strong><?php echo esc_html( $c['callout_label'] ); ?></strong>
							<?php endif; ?>
							<span data-ppsg-cp="callout"><?php self::inline( $c['callout_text'] ); ?></span>
						</p>
					<?php endif; ?>

					<ol class="ppsg-cp__list" data-ppsg-cp="list">
						<?php foreach ( $c['items'] as $item ) : ?>
							<li class="ppsg-cp__row">
								<span class="ppsg-cp__time"><?php echo esc_html( $item['time'] ); ?></span>
								<span class="ppsg-cp__text"><?php echo esc_html( $item['text'] ); ?></span>
								<?php if ( '' !== $item['tag'] ) : ?>
									<span class="ppsg-cp__tag"><?php echo esc_html( $item['tag'] ); ?></span>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ol>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	// Layout: compact.

	/**
	 * Beginner-friendly compact 3-period overview (homepage).
	 *
	 * @param string $uid     Instance ID.
	 * @param array  $c       Config.
	 * @param string $classes Root classes.
	 * @return string
	 */
	private static function render_compact_markup( $uid, $c, $classes ) {
		$id = 'ppsg_' . $uid . '_c_';

		$ages  = array(
			'8'  => '8 weeks (~2 months • Just home)',
			'10' => '10 weeks (~2.5 months)',
			'12' => '12 weeks (~3 months)',
			'16' => '16 weeks (~4 months)',
			'20' => '20 weeks (~4.5 months)',
			'24' => '24 weeks (~5.5 months)',
			'30' => '30 weeks (~7 months)',
		);
		$locs  = array(
			'outdoor' => 'Outdoor grass / yard',
			'indoor'  => 'Indoor pads / tray',
			'both'    => 'Both (Outdoor + Pads)',
		);
		$meals = array(
			'3' => '3 meals a day',
			'4' => '4 small meals',
			'2' => '2 meals a day',
		);
		$wakes = array();
		foreach ( array( '06:00', '06:30', '07:00', '07:30', '08:00' ) as $time ) {
			$wakes[ $time ] = self::clock_12h( $time );
		}
		$beds = array();
		foreach ( array( '21:00', '21:30', '22:00', '22:30', '23:00' ) as $time ) {
			$beds[ $time ] = self::clock_12h( $time );
		}

		ob_start();
		?>
		<div class="<?php echo esc_attr( $classes ); ?>"
			<?php echo self::data_attributes( $uid, $c ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in data_attributes(). ?>
			data-detail-url="<?php echo esc_url( $c['detail_url'] ); ?>"
			data-print-url="<?php echo esc_url( $c['print_url'] ); ?>">

			<div class="ppsg-compact-workbench">
				<div class="ppsg-compact-controls">
					<?php if ( '' !== $c['compact_tag'] ) : ?>
						<span class="ppsg-tag"><?php echo esc_html( $c['compact_tag'] ); ?></span>
					<?php endif; ?>
					<?php if ( '' !== $c['compact_heading'] ) : ?>
						<h3><?php self::inline( $c['compact_heading'] ); ?></h3>
					<?php endif; ?>
					<?php if ( '' !== $c['compact_intro'] ) : ?>
						<p class="ppsg-compact-intro"><?php self::inline( $c['compact_intro'] ); ?></p>
					<?php endif; ?>

					<div class="ppsg-compact-fields">
						<div class="ppsg-compact-field ppsg-compact-field--full">
							<label for="<?php echo esc_attr( $id . 'age' ); ?>" class="ppsg-label">Puppy’s Age</label>
							<select id="<?php echo esc_attr( $id . 'age' ); ?>" data-ppsg="age-select" class="ppsg-select">
								<?php self::print_options( $ages, (string) $c['default_age'], $c['default_age'] . ' weeks' ); ?>
							</select>
						</div>

						<div class="ppsg-compact-field">
							<label for="<?php echo esc_attr( $id . 'loc' ); ?>" class="ppsg-label">Where Do They Pee?</label>
							<select id="<?php echo esc_attr( $id . 'loc' ); ?>" data-ppsg="loc-select" class="ppsg-select">
								<?php self::print_options( $locs, $c['potty_location'] ); ?>
							</select>
						</div>

						<div class="ppsg-compact-field">
							<label for="<?php echo esc_attr( $id . 'meals' ); ?>" class="ppsg-label">Meals a Day</label>
							<select id="<?php echo esc_attr( $id . 'meals' ); ?>" data-ppsg="meals-select" class="ppsg-select">
								<?php self::print_options( $meals, (string) $c['default_meals'] ); ?>
							</select>
						</div>

						<div class="ppsg-compact-field">
							<label for="<?php echo esc_attr( $id . 'wake' ); ?>" class="ppsg-label">Morning Wake-Up</label>
							<select id="<?php echo esc_attr( $id . 'wake' ); ?>" data-ppsg="wake-select" class="ppsg-select">
								<?php self::print_options( $wakes, $c['default_wake'], self::clock_12h( $c['default_wake'] ) ); ?>
							</select>
						</div>

						<div class="ppsg-compact-field">
							<label for="<?php echo esc_attr( $id . 'bed' ); ?>" class="ppsg-label">Nightly Bedtime</label>
							<select id="<?php echo esc_attr( $id . 'bed' ); ?>" data-ppsg="bed-select" class="ppsg-select">
								<?php self::print_options( $beds, $c['default_bed'], self::clock_12h( $c['default_bed'] ) ); ?>
							</select>
						</div>
					</div>

					<p data-ppsg="compact-status" class="ppsg-compact-note" role="status" aria-live="polite">
						Updates automatically &bull; Includes 3 meals &amp; 2 daytime crate naps.
					</p>
				</div>

				<div data-ppsg="compact-output" class="ppsg-compact-output" aria-live="polite">
					<div class="ppsg-compact-head">
						<h3 data-ppsg="compact-title">10 weeks (~2.5 mos) Core Rhythm</h3>
						<span data-ppsg="compact-badge" class="ppsg-tag">7 Must-Do Trips</span>
					</div>

					<div data-ppsg="compact-callout" class="ppsg-callout">
						<strong>When awake &amp; playing:</strong> Offer a quick potty check every <strong>60–90 mins</strong> (never wake a sleeping puppy during daytime naps).
					</div>

					<div data-ppsg="compact-timeline"></div>

					<?php
					$show_detail = '' !== $c['detail_url'] && '' !== $c['detail_text'];
					$show_print  = '' !== $c['print_url'] && '' !== $c['print_text'];
					?>
					<?php if ( $show_detail || $show_print ) : ?>
						<div class="ppsg-compact-footer">
							<?php if ( $show_detail ) : ?>
								<a data-ppsg="detail-link" href="<?php echo esc_url( $c['detail_url'] ); ?>" class="ppsg-btn-primary">
									<span><?php echo esc_html( $c['detail_text'] ); ?></span>
									<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
								</a>
							<?php endif; ?>
							<?php if ( $show_print ) : ?>
								<a data-ppsg="print-link" href="<?php echo esc_url( $c['print_url'] ); ?>" class="ppsg-text-link"><?php echo esc_html( $c['print_text'] ); ?></a>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	// Layouts: full (in-post) & page (standalone 2-column).

	/**
	 * Deep-dive planner.
	 *
	 * @param string $uid     Instance ID.
	 * @param array  $c       Config.
	 * @param string $classes Root classes.
	 * @return string
	 */
	private static function render_full_markup( $uid, $c, $classes ) {
		$mode          = 'page' === $c['layout'] ? 'page' : 'full';
		$wrapper_class = 'page' === $mode ? 'ppsg-page-workbench' : 'ppsg-post-card';
		$radio_name    = 'ppsg_loc_' . $uid;
		$id            = 'ppsg_' . $uid . '_';
		$meals         = array(
			'2' => '2 meals a day',
			'3' => '3 meals a day (most puppies)',
			'4' => '4 small meals (young pups)',
		);
		$locations     = array(
			'out'  => array( 'outdoor', 'Outdoor' ),
			'in'   => array( 'indoor', 'Indoor pads' ),
			'both' => array( 'both', 'Both' ),
		);

		ob_start();
		?>
		<div<?php echo '' !== $c['anchor'] ? ' id="' . esc_attr( $c['anchor'] ) . '"' : ''; ?>
			class="<?php echo esc_attr( $classes ); ?>"
			<?php echo self::data_attributes( $uid, array_merge( $c, array( 'layout' => $mode ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in data_attributes(). ?>
			data-print-url="<?php echo esc_url( $c['print_url'] ); ?>">

			<div class="<?php echo esc_attr( $wrapper_class ); ?>">
				<div class="ppsg-panel">
					<?php if ( '' !== $c['panel_title'] || '' !== $c['panel_sub'] ) : ?>
						<div class="ppsg-panel__head">
							<?php if ( '' !== $c['panel_title'] ) : ?>
								<h3 class="ppsg-panel__title"><?php self::inline( $c['panel_title'] ); ?></h3>
							<?php endif; ?>
							<?php if ( '' !== $c['panel_sub'] ) : ?>
								<p class="ppsg-panel__sub"><?php self::inline( $c['panel_sub'] ); ?></p>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<form class="ppsg-form" onsubmit="return false;" novalidate>
						<div class="ppsg-field">
							<div class="ppsg-field__top">
								<label for="<?php echo esc_attr( $id . 'age' ); ?>" class="ppsg-label">1. Puppy’s age</label>
								<span data-ppsg="age-badge" class="ppsg-age-readout"><?php echo esc_html( $c['default_age'] . ' weeks' ); ?></span>
							</div>
							<input
								type="range"
								id="<?php echo esc_attr( $id . 'age' ); ?>"
								data-ppsg="age-range"
								class="ppsg-range"
								min="8"
								max="32"
								step="1"
								value="<?php echo esc_attr( (string) $c['default_age'] ); ?>"
							/>
							<div class="ppsg-scale-marks" aria-hidden="true">
								<span>2 mos</span>
								<span>4 mos</span>
								<span>6 mos</span>
								<span>7.5 mos</span>
							</div>
						</div>

						<div class="ppsg-time-pair">
							<div class="ppsg-field">
								<label for="<?php echo esc_attr( $id . 'wake' ); ?>" class="ppsg-label">2. Wake-up</label>
								<input type="time" id="<?php echo esc_attr( $id . 'wake' ); ?>" data-ppsg="wake-input" class="ppsg-input" value="<?php echo esc_attr( $c['default_wake'] ); ?>" required />
							</div>
							<div class="ppsg-field">
								<label for="<?php echo esc_attr( $id . 'bed' ); ?>" class="ppsg-label">Bedtime</label>
								<input type="time" id="<?php echo esc_attr( $id . 'bed' ); ?>" data-ppsg="bed-input" class="ppsg-input" value="<?php echo esc_attr( $c['default_bed'] ); ?>" required />
							</div>
						</div>

						<div class="ppsg-field">
							<span class="ppsg-label" id="<?php echo esc_attr( $id . 'loc_lbl' ); ?>">3. Where do they pee?</span>
							<div class="ppsg-segmented" role="radiogroup" aria-labelledby="<?php echo esc_attr( $id . 'loc_lbl' ); ?>">
								<?php foreach ( $locations as $suffix => $location ) : ?>
									<div class="ppsg-segmented__option">
										<input type="radio" id="<?php echo esc_attr( $id . $suffix ); ?>" name="<?php echo esc_attr( $radio_name ); ?>" value="<?php echo esc_attr( $location[0] ); ?>" class="ppsg-segmented__input" <?php checked( $c['potty_location'], $location[0] ); ?> />
										<label for="<?php echo esc_attr( $id . $suffix ); ?>" class="ppsg-segmented__label"><?php echo esc_html( $location[1] ); ?></label>
									</div>
								<?php endforeach; ?>
							</div>
						</div>

						<div class="ppsg-field">
							<label for="<?php echo esc_attr( $id . 'meals' ); ?>" class="ppsg-label">4. Meals a day</label>
							<select id="<?php echo esc_attr( $id . 'meals' ); ?>" data-ppsg="meals-select" class="ppsg-select">
								<?php self::print_options( $meals, (string) $c['default_meals'] ); ?>
							</select>

							<details data-ppsg="meals-drawer" class="ppsg-meals-drawer">
								<summary class="ppsg-meals-drawer__summary">
									<span data-ppsg="meals-summary">Meals at 7:00 AM, 12:00 PM, 6:00 PM</span>
									<span class="ppsg-meals-drawer__action">Edit times ▾</span>
								</summary>
								<div data-ppsg="meals-grid" class="ppsg-meals-grid"></div>
							</details>
						</div>

						<div data-ppsg="error-box" class="ppsg-error-box" role="alert" aria-live="assertive">
							<div class="ppsg-error-box__title">Quick fix needed:</div>
							<ul data-ppsg="error-list" class="ppsg-error-box__list"></ul>
						</div>
					</form>
				</div>

				<div class="ppsg-sheet" aria-live="polite">
					<div class="ppsg-sheet__top">
						<div>
							<h3 data-ppsg="sheet-title" class="ppsg-sheet__title">Your Daily Plan</h3>
							<p data-ppsg="sheet-meta" class="ppsg-sheet__meta"><?php echo esc_html( self::clock_12h( $c['default_wake'] ) . ' – ' . self::clock_12h( $c['default_bed'] ) ); ?></p>
						</div>

						<div class="ppsg-sheet__actions">
							<button type="button" data-ppsg="copy-btn" class="ppsg-action-btn">
								<span data-ppsg="copy-label">Copy schedule</span>
							</button>
							<button type="button" data-ppsg="print-btn" class="ppsg-action-btn">
								<span>Print for fridge</span>
							</button>
							<?php if ( 'full' === $mode && '' !== $c['print_url'] ) : ?>
								<a data-ppsg="standalone-link" href="<?php echo esc_url( $c['print_url'] ); ?>" class="ppsg-action-btn">Full-page view ↗</a>
							<?php endif; ?>
						</div>
					</div>

					<div class="ppsg-pillars">
						<div class="ppsg-pillar">
							<span data-ppsg="pillar-must-val" class="ppsg-pillar__val">7 must-do trips</span>
							<span data-ppsg="pillar-must-desc" class="ppsg-pillar__desc">After sleep &amp; meals (+7 optional if awake)</span>
						</div>
						<div class="ppsg-pillar">
							<span data-ppsg="pillar-awake-val" class="ppsg-pillar__val">Every 60–90m</span>
							<span class="ppsg-pillar__desc">Quick check only while awake &amp; loose</span>
						</div>
						<div class="ppsg-pillar">
							<span data-ppsg="pillar-meals-val" class="ppsg-pillar__val">3 meals • 2 naps</span>
							<span class="ppsg-pillar__desc">Crate rest prevents overtired accidents</span>
						</div>
					</div>

					<div class="ppsg-legend">
						<span class="ppsg-legend__item"><span class="ppsg-dot ppsg-dot--must" aria-hidden="true"></span><strong>Must-do:</strong> Right after waking or eating (don’t skip!)</span>
						<span class="ppsg-legend__item"><span class="ppsg-dot ppsg-dot--awake" aria-hidden="true"></span><strong>If awake:</strong> Only if playing freely—never wake a sleeping puppy</span>
					</div>

					<div class="ppsg-toolbar">
						<div class="ppsg-filters" role="group" aria-label="Schedule detail level">
							<button type="button" class="ppsg-filter-btn is-active" data-ppsg-filter="key">Key routine (14)</button>
							<button type="button" class="ppsg-filter-btn" data-ppsg-filter="all">Include extra awake checks (24)</button>
						</div>

						<button type="button" data-ppsg="toggle-periods" class="ppsg-toggle-periods-btn">
							<?php echo esc_html( 'page' === $mode ? 'Collapse periods' : 'Expand all 3 periods' ); ?>
						</button>
					</div>

					<div data-ppsg="periods-container" class="ppsg-periods"></div>

					<div class="ppsg-tips-box">
						<div class="ppsg-tips-box__title">Good to know for this age</div>
						<ul data-ppsg="notes-list" class="ppsg-notes-list"></ul>
					</div>

					<details class="ppsg-vet-details">
						<summary>Veterinary safety note &amp; sources (AKC, VCA, Merck Veterinary Manual) ▾</summary>
						<div class="ppsg-vet-details__body">
							<div data-ppsg="medical-box"></div>
							<div data-ppsg="disclaimer"></div>
						</div>
					</details>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
