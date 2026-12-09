<?php
/**
 * Blocks:
 * - `ppsg/schedule-form` "Puppy Schedule Form": pick a Schedule Form (attribute formId) and show it.
 * - `puppy/schedule-planner` (legacy, hidden from the inserter): the former puppy-theme block, kept so
 *   existing content keeps rendering; its attributes are mapped to a "checkpoints" config.
 *
 * @package puppy-potty-schedule
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PPSG_Blocks.
 */
final class PPSG_Blocks {

	/**
	 * Boot hooks.
	 */
	public static function init() {
		// After PPSG_Schedule_Plugin::register_assets() (priority 10): editorStyle handle must exist.
		add_action( 'init', array( __CLASS__, 'register' ), 20 );
	}

	/**
	 * Register both blocks.
	 */
	public static function register() {
		$block = register_block_type(
			PPSG_PLUGIN_DIR . 'blocks/schedule-form',
			array( 'render_callback' => array( __CLASS__, 'render_schedule_form' ) )
		);

		if ( $block && ! empty( $block->editor_script_handles ) ) {
			wp_add_inline_script(
				$block->editor_script_handles[0],
				'window.ppsgScheduleForm = ' . wp_json_encode(
					array(
						'listUrl'  => admin_url( 'edit.php?post_type=' . PPSG_Forms::POST_TYPE ),
						'newUrl'   => admin_url( 'post-new.php?post_type=' . PPSG_Forms::POST_TYPE ),
						'editUrl'  => admin_url( 'post.php?action=edit&post=' ),
						'canEdit'  => current_user_can( 'edit_pages' ),
						'postType' => PPSG_Forms::POST_TYPE,
					)
				) . ';',
				'before'
			);
		}

		// Do not take over the legacy name if something else (e.g. an older theme) still registers it.
		if ( ! WP_Block_Type_Registry::get_instance()->is_registered( 'puppy/schedule-planner' ) ) {
			register_block_type(
				PPSG_PLUGIN_DIR . 'blocks/legacy-schedule-planner',
				array( 'render_callback' => array( __CLASS__, 'render_legacy_planner' ) )
			);
		}
	}

	/**
	 * Block editor preview request (ServerSideRender)?
	 *
	 * @return bool
	 */
	private static function is_editor_preview() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only context check.
		return defined( 'REST_REQUEST' ) && REST_REQUEST && isset( $_GET['context'] ) && 'edit' === $_GET['context'];
	}

	/**
	 * Render `ppsg/schedule-form`.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render_schedule_form( $attributes ) {
		$form_id = absint( $attributes['formId'] ?? 0 );
		$html    = $form_id ? PPSG_Schedule_Plugin::render_form( $form_id ) : '';

		if ( '' === $html ) {
			if ( ! self::is_editor_preview() ) {
				return '';
			}
			$message = $form_id
				? __( 'This schedule form does not exist or is not published.', 'puppy-potty-schedule' )
				: __( 'Select a schedule form in the block settings.', 'puppy-potty-schedule' );
			return '<div class="ppsg-placeholder">' . esc_html( $message ) . '</div>';
		}

		return sprintf(
			'<div %1$s>%2$s</div>',
			get_block_wrapper_attributes( array( 'class' => 'ppsg-block' ) ),
			$html
		);
	}

	/**
	 * Render the legacy theme block `puppy/schedule-planner` with the checkpoints layout.
	 * Wrapper keeps the theme's section frame (block-section + site-container) when the theme provides it.
	 *
	 * @param array $a Block attributes.
	 * @return string
	 */
	public static function render_legacy_planner( $a ) {
		$a    = (array) $a;
		$text = static function ( $key, $toggle = null ) use ( $a ) {
			if ( null !== $toggle && isset( $a[ $toggle ] ) && false === $a[ $toggle ] ) {
				return '';
			}
			return (string) ( $a[ $key ] ?? '' );
		};

		$show_callout = ! isset( $a['showCallout'] ) || false !== $a['showCallout'];

		$config = array(
			'layout'               => 'checkpoints',
			'default_age'          => (int) ( $a['defaultAge'] ?? 8 ),
			'default_meals'        => (string) ( $a['defaultMeals'] ?? 3 ),
			'default_wake'         => (string) ( $a['defaultWake'] ?? '07:00' ),
			'default_bed'          => (string) ( $a['defaultBed'] ?? '22:00' ),
			'potty_location'       => (string) ( $a['pottyLocation'] ?? 'outdoor' ),
			'heading_level'        => (string) ( $a['headingLevel'] ?? 2 ),
			'badge'                => wp_strip_all_tags( $text( 'badge', 'showBadge' ) ),
			'heading'              => $text( 'heading', 'showHeading' ),
			'description'          => $text( 'description', 'showDescription' ),
			'age_label'            => wp_strip_all_tags( $text( 'ageLabel' ) ),
			'meals_label'          => wp_strip_all_tags( $text( 'mealsLabel' ) ),
			'wake_label'           => wp_strip_all_tags( $text( 'wakeLabel' ) ),
			'bed_label'            => wp_strip_all_tags( $text( 'bedLabel' ) ),
			'button_text'          => wp_strip_all_tags( $text( 'buttonText' ) ),
			'note'                 => $text( 'note', 'showNote' ),
			'result_title'         => wp_strip_all_tags( $text( 'resultTitle' ) ),
			'result_title_updated' => wp_strip_all_tags( $text( 'resultTitleUpdated' ) ),
			'result_badge'         => wp_strip_all_tags( $text( 'resultBadge', 'showResultBadge' ) ),
			'callout_label'        => $show_callout ? wp_strip_all_tags( $text( 'calloutLabel' ) ) : '',
			'callout_text'         => $show_callout ? $text( 'calloutText' ) : '',
		);

		if ( isset( $a['items'] ) && is_array( $a['items'] ) ) {
			$config['items'] = array_map(
				static function ( $item ) {
					return array_map( 'wp_strip_all_tags', array_map( 'strval', (array) $item ) );
				},
				$a['items']
			);
		}

		// Section frame: theme helper when available, otherwise the same padding / background inline.
		if ( function_exists( 'puppy_block_section_style' ) ) {
			$style = puppy_block_section_style( $a );
		} else {
			$background = sanitize_key( (string) ( $a['backgroundColor'] ?? 'transparent' ) );
			$style      = sprintf(
				'padding-top:%1$dpx;padding-bottom:%2$dpx;background-color:%3$s;',
				absint( $a['paddingTop'] ?? 68 ),
				absint( $a['paddingBottom'] ?? 68 ),
				'transparent' === $background || '' === $background ? 'transparent' : 'var(--wp--preset--color--' . $background . ')'
			);
		}

		return sprintf(
			'<section %1$s><div class="site-container">%2$s</div></section>',
			get_block_wrapper_attributes(
				array(
					'class' => 'block-section ppsg-legacy-planner',
					'style' => $style,
				)
			),
			PPSG_Schedule_Plugin::render_config( $config )
		);
	}
}
