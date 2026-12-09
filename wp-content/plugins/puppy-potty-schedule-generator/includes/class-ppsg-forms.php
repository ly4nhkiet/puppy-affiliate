<?php
/**
 * Schedule Forms — admin-managed form configurations (post type `ppsg_form`).
 *
 * Each form = title + one config array (post meta `_ppsg_form_config`): layout
 * (checkpoints | compact | full | page), default puppy values, links and display texts.
 * A form is shown by the block "Puppy Schedule Form" (select the form) or by the
 * shortcode `[puppy_potty_schedule id="123"]`.
 *
 * @package puppy-potty-schedule
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PPSG_Forms.
 */
final class PPSG_Forms {

	const POST_TYPE = 'ppsg_form';
	const META_KEY  = '_ppsg_form_config';
	const NONCE     = 'ppsg_form_config_nonce';

	/** Puppy ages offered in the checkpoints form (weeks). */
	const CHECKPOINT_AGES = array( 8, 9, 10, 11, 12, 14, 16, 20, 24, 28, 32 );

	/**
	 * Boot hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );

		if ( is_admin() ) {
			add_action( 'add_meta_boxes_' . self::POST_TYPE, array( __CLASS__, 'add_meta_boxes' ) );
			add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save' ), 10, 2 );
			add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'admin_columns' ) );
			add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'admin_column_content' ), 10, 2 );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		}
	}

	/**
	 * Post type: admin-only UI, exposed in REST so the block editor can list the forms.
	 */
	public static function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'          => array(
					'name'               => __( 'Schedule Forms', 'puppy-potty-schedule' ),
					'singular_name'      => __( 'Schedule Form', 'puppy-potty-schedule' ),
					'menu_name'          => __( 'Puppy Schedule', 'puppy-potty-schedule' ),
					'all_items'          => __( 'Schedule Forms', 'puppy-potty-schedule' ),
					'add_new'            => __( 'Add New Form', 'puppy-potty-schedule' ),
					'add_new_item'       => __( 'Add New Schedule Form', 'puppy-potty-schedule' ),
					'edit_item'          => __( 'Edit Schedule Form', 'puppy-potty-schedule' ),
					'new_item'           => __( 'New Schedule Form', 'puppy-potty-schedule' ),
					'search_items'       => __( 'Search Schedule Forms', 'puppy-potty-schedule' ),
					'not_found'          => __( 'No schedule forms found.', 'puppy-potty-schedule' ),
					'not_found_in_trash' => __( 'No schedule forms found in Trash.', 'puppy-potty-schedule' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => true,
				'menu_position'   => 58,
				'menu_icon'       => 'dashicons-clock',
				'show_in_rest'    => true,
				'rest_base'       => 'ppsg-forms',
				'supports'        => array( 'title' ),
				'capability_type' => 'page',
				'map_meta_cap'    => true,
			)
		);
	}

	/**
	 * Layouts a form can use.
	 *
	 * @return array<string, string>
	 */
	public static function layouts() {
		return array(
			'checkpoints' => __( 'Checkpoints — form + key daily checkpoints (“Preview Your Puppy’s Daily Schedule”)', 'puppy-potty-schedule' ),
			'compact'     => __( 'Compact — 3-period overview that links to the full plan (homepage)', 'puppy-potty-schedule' ),
			'full'        => __( 'Full — deep-dive planner with collapsible periods (inside a post)', 'puppy-potty-schedule' ),
			'page'        => __( 'Page — full-width printable planner (standalone tool page)', 'puppy-potty-schedule' ),
		);
	}

	/**
	 * Field schema, grouped in sections. `layouts` = layouts that use the field (empty = all).
	 * Types: select, number, time, url, text (plain), inline (allows <strong>, <em>, <a>, <br>), items.
	 *
	 * @return array
	 */
	public static function sections() {
		$all     = array();
		$cp      = array( 'checkpoints' );
		$compact = array( 'compact' );
		$planner = array( 'full', 'page' );

		return array(
			'general'     => array(
				'title'  => __( 'Layout & default values', 'puppy-potty-schedule' ),
				'fields' => array(
					'layout'         => array(
						'type'    => 'select',
						'label'   => __( 'Layout', 'puppy-potty-schedule' ),
						'options' => self::layouts(),
						'default' => 'checkpoints',
						'layouts' => $all,
					),
					'default_age'    => array(
						'type'        => 'number',
						'label'       => __( 'Default puppy age (weeks)', 'puppy-potty-schedule' ),
						'min'         => 8,
						'max'         => 32,
						'default'     => 8,
						'description' => __( '8–32 weeks.', 'puppy-potty-schedule' ),
						'layouts'     => $all,
					),
					'default_meals'  => array(
						'type'    => 'select',
						'label'   => __( 'Default meals per day', 'puppy-potty-schedule' ),
						'options' => array(
							'2' => '2',
							'3' => '3',
							'4' => '4',
						),
						'default' => '3',
						'layouts' => $all,
					),
					'default_wake'   => array(
						'type'    => 'time',
						'label'   => __( 'Default wake-up time', 'puppy-potty-schedule' ),
						'default' => '07:00',
						'layouts' => $all,
					),
					'default_bed'    => array(
						'type'        => 'time',
						'label'       => __( 'Default bedtime', 'puppy-potty-schedule' ),
						'default'     => '22:00',
						'description' => __( 'Must be at least 6 hours after wake-up time.', 'puppy-potty-schedule' ),
						'layouts'     => $all,
					),
					'potty_location' => array(
						'type'        => 'select',
						'label'       => __( 'Potty location', 'puppy-potty-schedule' ),
						'options'     => array(
							'outdoor' => __( 'Outdoor grass / yard', 'puppy-potty-schedule' ),
							'indoor'  => __( 'Indoor pads / tray', 'puppy-potty-schedule' ),
							'both'    => __( 'Both (outdoor + pads)', 'puppy-potty-schedule' ),
						),
						'default'     => 'outdoor',
						'description' => __( 'Checkpoints layout: fixed location used for the wording. Other layouts: pre-selected value (visitors can change it).', 'puppy-potty-schedule' ),
						'layouts'     => $all,
					),
				),
			),
			'checkpoints' => array(
				'title'       => __( 'Checkpoints layout — texts', 'puppy-potty-schedule' ),
				'description' => __( 'Leave a text empty to hide it.', 'puppy-potty-schedule' ),
				'fields'      => array(
					'heading_level'        => array(
						'type'    => 'select',
						'label'   => __( 'Heading tag', 'puppy-potty-schedule' ),
						'options' => array(
							'2' => 'H2',
							'3' => 'H3',
						),
						'default' => '2',
						'layouts' => $cp,
					),
					'badge'                => array(
						'type'    => 'text',
						'label'   => __( 'Badge', 'puppy-potty-schedule' ),
						'default' => 'Free Interactive Planner',
						'layouts' => $cp,
					),
					'heading'              => array(
						'type'    => 'inline',
						'label'   => __( 'Heading', 'puppy-potty-schedule' ),
						'default' => 'Preview Your Puppy’s Daily Schedule',
						'layouts' => $cp,
					),
					'description'          => array(
						'type'    => 'inline',
						'label'   => __( 'Description', 'puppy-potty-schedule' ),
						'default' => 'Adjust your household hours to see recommended biological bathroom checkpoints.',
						'rows'    => 2,
						'layouts' => $cp,
					),
					'age_label'            => array(
						'type'    => 'text',
						'label'   => __( 'Label: age', 'puppy-potty-schedule' ),
						'default' => 'Puppy Age',
						'layouts' => $cp,
					),
					'meals_label'          => array(
						'type'    => 'text',
						'label'   => __( 'Label: meals', 'puppy-potty-schedule' ),
						'default' => 'Meals Per Day',
						'layouts' => $cp,
					),
					'wake_label'           => array(
						'type'    => 'text',
						'label'   => __( 'Label: wake-up', 'puppy-potty-schedule' ),
						'default' => 'Wake-Up Time',
						'layouts' => $cp,
					),
					'bed_label'            => array(
						'type'    => 'text',
						'label'   => __( 'Label: bedtime', 'puppy-potty-schedule' ),
						'default' => 'Bedtime',
						'layouts' => $cp,
					),
					'button_text'          => array(
						'type'    => 'text',
						'label'   => __( 'Button text', 'puppy-potty-schedule' ),
						'default' => 'Update Daily Schedule',
						'layouts' => $cp,
					),
					'note'                 => array(
						'type'    => 'inline',
						'label'   => __( 'Note under the form', 'puppy-potty-schedule' ),
						'default' => 'Showing sample checkpoints for an 8–10 week puppy.',
						'layouts' => $cp,
					),
					'result_title'         => array(
						'type'    => 'text',
						'label'   => __( 'Result title (sample)', 'puppy-potty-schedule' ),
						'default' => 'Sample Daily Checkpoints',
						'layouts' => $cp,
					),
					'result_title_updated' => array(
						'type'        => 'text',
						'label'       => __( 'Result title (after update)', 'puppy-potty-schedule' ),
						'default'     => 'Your Daily Checkpoints',
						'description' => __( 'Replaces the result title once the visitor presses the button.', 'puppy-potty-schedule' ),
						'layouts'     => $cp,
					),
					'result_badge'         => array(
						'type'    => 'text',
						'label'   => __( 'Result badge (sample)', 'puppy-potty-schedule' ),
						'default' => '8 – 10 Weeks',
						'layouts' => $cp,
					),
					'callout_label'        => array(
						'type'    => 'text',
						'label'   => __( 'Callout label', 'puppy-potty-schedule' ),
						'default' => 'Active daytime limit:',
						'layouts' => $cp,
					),
					'callout_text'         => array(
						'type'    => 'inline',
						'label'   => __( 'Callout text (sample)', 'puppy-potty-schedule' ),
						'default' => '45 – 60 minutes awake, plus within 15 minutes after every meal, drink, or nap.',
						'rows'    => 2,
						'layouts' => $cp,
					),
					'items'                => array(
						'type'        => 'items',
						'label'       => __( 'Sample checkpoints', 'puppy-potty-schedule' ),
						'description' => __( 'Shown before the visitor presses the button. One per line: time | text | tag.', 'puppy-potty-schedule' ),
						'default'     => array(
							array(
								'time' => '07:00 AM',
								'text' => 'Wake up & carry straight outside before making coffee',
								'tag'  => 'Wake Trigger',
							),
							array(
								'time' => '07:30 AM',
								'text' => 'Breakfast & water, followed by outdoor break (+15 min)',
								'tag'  => 'Meal 1',
							),
							array(
								'time' => '09:30 AM',
								'text' => 'Wake from morning crate nap & calm leash potty trip',
								'tag'  => 'Post-Nap',
							),
							array(
								'time' => '12:30 PM',
								'text' => 'Midday lunch, active play & immediate outdoor cue',
								'tag'  => 'Meal 2',
							),
							array(
								'time' => '10:00 PM',
								'text' => 'Quiet, low-light last call before overnight crate sleep',
								'tag'  => 'Bedtime',
							),
						),
						'layouts'     => $cp,
					),
				),
			),
			'compact'     => array(
				'title'       => __( 'Compact layout — texts & links', 'puppy-potty-schedule' ),
				'description' => __( 'Leave a text empty to hide it.', 'puppy-potty-schedule' ),
				'fields'      => array(
					'compact_tag'     => array(
						'type'    => 'text',
						'label'   => __( 'Badge', 'puppy-potty-schedule' ),
						'default' => 'Free Daily Planner',
						'layouts' => $compact,
					),
					'compact_heading' => array(
						'type'    => 'inline',
						'label'   => __( 'Heading', 'puppy-potty-schedule' ),
						'default' => 'Know When Your Puppy Needs to Go',
						'layouts' => $compact,
					),
					'compact_intro'   => array(
						'type'    => 'inline',
						'label'   => __( 'Intro', 'puppy-potty-schedule' ),
						'default' => 'Pick your puppy’s age and sleep hours to see the core bathroom times that prevent indoor accidents.',
						'rows'    => 2,
						'layouts' => $compact,
					),
					'detail_url'      => array(
						'type'        => 'url',
						'label'       => __( 'Full plan URL', 'puppy-potty-schedule' ),
						'default'     => '',
						'description' => __( 'Post / page showing a Full or Page form. Empty = global default from Settings. The visitor’s choices are passed in the URL.', 'puppy-potty-schedule' ),
						'layouts'     => $compact,
					),
					'detail_text'     => array(
						'type'    => 'text',
						'label'   => __( 'Full plan button text', 'puppy-potty-schedule' ),
						'default' => 'See Full Hour-by-Hour Plan & Print',
						'layouts' => $compact,
					),
					'print_text'      => array(
						'type'    => 'text',
						'label'   => __( 'Print link text', 'puppy-potty-schedule' ),
						'default' => 'Print-Ready Fridge Sheet →',
						'layouts' => $compact,
					),
					'print_url'       => array(
						'type'        => 'url',
						'label'       => __( 'Print page URL', 'puppy-potty-schedule' ),
						'default'     => '',
						'description' => __( 'Optional standalone page showing a Page form. Empty = global default from Settings. Compact: link under the button; Full: “Full-page view” button.', 'puppy-potty-schedule' ),
						'layouts'     => array( 'compact', 'full' ),
					),
				),
			),
			'planner'     => array(
				'title'       => __( 'Full / Page layout — texts', 'puppy-potty-schedule' ),
				'description' => __( 'Leave a text empty to hide it.', 'puppy-potty-schedule' ),
				'fields'      => array(
					'panel_title' => array(
						'type'    => 'inline',
						'label'   => __( 'Heading', 'puppy-potty-schedule' ),
						'default' => 'Build Your Puppy’s Accident-Free Daily Plan',
						'layouts' => $planner,
					),
					'panel_sub'   => array(
						'type'    => 'inline',
						'label'   => __( 'Intro', 'puppy-potty-schedule' ),
						'default' => 'Slide to match your puppy’s age and hours—meal and nap times adjust automatically.',
						'rows'    => 2,
						'layouts' => $planner,
					),
					'anchor'      => array(
						'type'        => 'text',
						'label'       => __( 'HTML anchor', 'puppy-potty-schedule' ),
						'default'     => 'custom-schedule-builder',
						'description' => __( 'Element id, so the compact layout can link to “…/your-post/#custom-schedule-builder”.', 'puppy-potty-schedule' ),
						'layouts'     => $planner,
					),
				),
			),
		);
	}

	/**
	 * Flat map key => field definition.
	 *
	 * @return array
	 */
	public static function fields() {
		$fields = array();
		foreach ( self::sections() as $section ) {
			$fields = array_merge( $fields, $section['fields'] );
		}
		return $fields;
	}

	/**
	 * Default config.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array_map(
			static function ( $field ) {
				return $field['default'];
			},
			self::fields()
		);
	}

	/**
	 * Config of a form (defaults for missing keys).
	 *
	 * @param int $form_id Form post ID.
	 * @return array|null Null when the post is not a schedule form.
	 */
	public static function get_config( $form_id ) {
		$post = get_post( absint( $form_id ) );
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return null;
		}

		$saved = get_post_meta( $post->ID, self::META_KEY, true );

		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/**
	 * Allowed inline HTML for `inline` fields.
	 *
	 * @return array
	 */
	public static function inline_tags() {
		return array(
			'strong' => array(),
			'em'     => array(),
			'br'     => array(),
			'a'      => array(
				'href'   => true,
				'target' => true,
				'rel'    => true,
			),
		);
	}

	/**
	 * Sanitize a raw config array (from the meta box or any other source).
	 *
	 * @param array $input Raw values.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input  = is_array( $input ) ? $input : array();
		$output = array();

		foreach ( self::fields() as $key => $field ) {
			$value = $input[ $key ] ?? $field['default'];

			switch ( $field['type'] ) {
				case 'select':
					$value = array_key_exists( (string) $value, $field['options'] ) ? (string) $value : $field['default'];
					break;
				case 'number':
					$value = max( $field['min'], min( $field['max'], absint( $value ) ) );
					break;
				case 'time':
					$value = preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', (string) $value ) ? (string) $value : $field['default'];
					break;
				case 'url':
					$value = esc_url_raw( trim( (string) $value ) );
					break;
				case 'inline':
					$value = trim( wp_kses( (string) $value, self::inline_tags() ) );
					break;
				case 'items':
					$value = self::sanitize_items( $value );
					break;
				default:
					$value = sanitize_text_field( (string) $value );
			}

			$output[ $key ] = $value;
		}

		$output['anchor'] = sanitize_html_class( $output['anchor'] );

		return $output;
	}

	/**
	 * Items: array of {time, text, tag} or textarea lines "time | text | tag".
	 *
	 * @param mixed $value Raw value.
	 * @return array
	 */
	public static function sanitize_items( $value ) {
		if ( is_string( $value ) ) {
			$rows = array();
			foreach ( preg_split( '/\r\n|\r|\n/', $value ) as $line ) {
				$parts  = array_map( 'trim', explode( '|', $line ) );
				$rows[] = array(
					'time' => $parts[0] ?? '',
					'text' => $parts[1] ?? '',
					'tag'  => $parts[2] ?? '',
				);
			}
			$value = $rows;
		}

		$items = array();
		foreach ( (array) $value as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$row = array(
				'time' => sanitize_text_field( (string) ( $item['time'] ?? '' ) ),
				'text' => sanitize_text_field( (string) ( $item['text'] ?? '' ) ),
				'tag'  => sanitize_text_field( (string) ( $item['tag'] ?? '' ) ),
			);
			if ( '' !== $row['time'] . $row['text'] ) {
				$items[] = $row;
			}
		}

		return array_slice( $items, 0, 12 );
	}

	// Admin.

	/**
	 * Meta boxes on the form edit screen.
	 */
	public static function add_meta_boxes() {
		add_meta_box(
			'ppsg-form-config',
			__( 'Form configuration', 'puppy-potty-schedule' ),
			array( __CLASS__, 'render_config_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);

		add_meta_box(
			'ppsg-form-embed',
			__( 'How to show this form', 'puppy-potty-schedule' ),
			array( __CLASS__, 'render_embed_box' ),
			self::POST_TYPE,
			'side'
		);
	}

	/**
	 * Config meta box.
	 *
	 * @param WP_Post $post Current form.
	 */
	public static function render_config_box( $post ) {
		$config = self::get_config( $post->ID );
		wp_nonce_field( 'ppsg_save_form_' . $post->ID, self::NONCE );

		echo '<div class="ppsg-form-config" data-ppsg-form-config>';

		foreach ( self::sections() as $section ) {
			$section_layouts = array();
			foreach ( $section['fields'] as $field ) {
				$section_layouts = array_merge( $section_layouts, $field['layouts'] );
			}
			$section_layouts = array_unique( $section_layouts );

			printf(
				'<div class="ppsg-form-config__section" data-ppsg-layouts="%s">',
				esc_attr( implode( ' ', $section_layouts ) )
			);
			printf( '<h3 class="ppsg-form-config__title">%s</h3>', esc_html( $section['title'] ) );
			if ( ! empty( $section['description'] ) ) {
				printf( '<p class="description">%s</p>', esc_html( $section['description'] ) );
			}

			echo '<table class="form-table" role="presentation"><tbody>';
			foreach ( $section['fields'] as $key => $field ) {
				printf( '<tr data-ppsg-layouts="%s">', esc_attr( implode( ' ', $field['layouts'] ) ) );
				printf(
					'<th scope="row"><label for="%1$s">%2$s</label></th><td>',
					esc_attr( 'ppsg_' . $key ),
					esc_html( $field['label'] )
				);
				self::render_field( $key, $field, $config[ $key ] );
				if ( ! empty( $field['description'] ) ) {
					printf( '<p class="description">%s</p>', esc_html( $field['description'] ) );
				}
				echo '</td></tr>';
			}
			echo '</tbody></table></div>';
		}

		echo '</div>';
	}

	/**
	 * One input of the config meta box.
	 *
	 * @param string $key   Field key.
	 * @param array  $field Field definition.
	 * @param mixed  $value Current value.
	 */
	private static function render_field( $key, $field, $value ) {
		$id   = 'ppsg_' . $key;
		$name = 'ppsg_config[' . $key . ']';

		switch ( $field['type'] ) {
			case 'select':
				printf(
					'<select id="%1$s" name="%2$s"%3$s>',
					esc_attr( $id ),
					esc_attr( $name ),
					'layout' === $key ? ' data-ppsg-layout-select' : ''
				);
				foreach ( $field['options'] as $option_value => $option_label ) {
					printf(
						'<option value="%1$s" %2$s>%3$s</option>',
						esc_attr( (string) $option_value ),
						selected( (string) $value, (string) $option_value, false ),
						esc_html( $option_label )
					);
				}
				echo '</select>';
				break;

			case 'number':
				printf(
					'<input type="number" id="%1$s" name="%2$s" value="%3$s" min="%4$d" max="%5$d" class="small-text">',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $value ),
					(int) $field['min'],
					(int) $field['max']
				);
				break;

			case 'time':
				printf(
					'<input type="time" id="%1$s" name="%2$s" value="%3$s">',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $value )
				);
				break;

			case 'url':
				printf(
					'<input type="url" id="%1$s" name="%2$s" value="%3$s" class="large-text" placeholder="https://">',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $value )
				);
				break;

			case 'items':
				$lines = array();
				foreach ( (array) $value as $item ) {
					$lines[] = implode( ' | ', array( $item['time'] ?? '', $item['text'] ?? '', $item['tag'] ?? '' ) );
				}
				printf(
					'<textarea id="%1$s" name="%2$s" rows="7" class="large-text code">%3$s</textarea>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_textarea( implode( "\n", $lines ) )
				);
				break;

			case 'inline':
				if ( ! empty( $field['rows'] ) ) {
					printf(
						'<textarea id="%1$s" name="%2$s" rows="%3$d" class="large-text">%4$s</textarea>',
						esc_attr( $id ),
						esc_attr( $name ),
						(int) $field['rows'],
						esc_textarea( (string) $value )
					);
					break;
				}
				// Single-line inline HTML: same input as text.
				// Fall through.

			default:
				printf(
					'<input type="text" id="%1$s" name="%2$s" value="%3$s" class="large-text">',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $value )
				);
		}
	}

	/**
	 * Side meta box: shortcode + block hint.
	 *
	 * @param WP_Post $post Current form.
	 */
	public static function render_embed_box( $post ) {
		$shortcode = sprintf( '[puppy_potty_schedule id="%d"]', $post->ID );
		?>
		<p><?php esc_html_e( 'Block editor: insert the block “Puppy Schedule Form” and pick this form.', 'puppy-potty-schedule' ); ?></p>
		<p><?php esc_html_e( 'Or paste the shortcode:', 'puppy-potty-schedule' ); ?></p>
		<input type="text" class="widefat code" readonly value="<?php echo esc_attr( $shortcode ); ?>" data-ppsg-select-on-focus>
		<?php if ( 'publish' !== $post->post_status ) : ?>
			<p class="description"><?php esc_html_e( 'The form shows on the site only after it is published.', 'puppy-potty-schedule' ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Save meta box values.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ self::NONCE ] ) ), 'ppsg_save_form_' . $post_id ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) || self::POST_TYPE !== $post->post_type ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized field by field in self::sanitize().
		$raw = isset( $_POST['ppsg_config'] ) && is_array( $_POST['ppsg_config'] ) ? wp_unslash( $_POST['ppsg_config'] ) : array();

		update_post_meta( $post_id, self::META_KEY, self::sanitize( $raw ) );
	}

	/**
	 * List table columns.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function admin_columns( $columns ) {
		$date = $columns['date'] ?? null;
		unset( $columns['date'] );

		$columns['ppsg_layout']    = __( 'Layout', 'puppy-potty-schedule' );
		$columns['ppsg_shortcode'] = __( 'Shortcode', 'puppy-potty-schedule' );

		if ( $date ) {
			$columns['date'] = $date;
		}
		return $columns;
	}

	/**
	 * List table column content.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 */
	public static function admin_column_content( $column, $post_id ) {
		if ( 'ppsg_layout' === $column ) {
			$config = self::get_config( $post_id );
			echo esc_html( ucfirst( (string) ( $config['layout'] ?? '' ) ) );
		} elseif ( 'ppsg_shortcode' === $column ) {
			printf( '<code>[puppy_potty_schedule id="%d"]</code>', (int) $post_id );
		}
	}

	/**
	 * Admin JS/CSS on the form edit screen.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function admin_assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || self::POST_TYPE !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		wp_enqueue_style( 'ppsg-admin', PPSG_PLUGIN_URL . 'assets/css/ppsg-admin.css', array(), PPSG_VERSION );
		wp_enqueue_script( 'ppsg-admin', PPSG_PLUGIN_URL . 'assets/js/ppsg-admin.js', array(), PPSG_VERSION, true );
	}
}
