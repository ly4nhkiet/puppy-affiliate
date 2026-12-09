<?php
/**
 * Global settings: Puppy Schedule → Settings (option `ppsg_settings`).
 *
 * @package puppy-potty-schedule
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PPSG_Settings.
 */
final class PPSG_Settings {

	const PAGE_SLUG = 'puppy-potty-schedule';

	/**
	 * Boot hooks.
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_menu', array( __CLASS__, 'register_settings_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PPSG_PLUGIN_FILE ), array( __CLASS__, 'add_plugin_action_links' ) );
	}

	/**
	 * Settings page URL.
	 *
	 * @return string
	 */
	public static function page_url() {
		return admin_url( 'edit.php?post_type=' . PPSG_Forms::POST_TYPE . '&page=' . self::PAGE_SLUG );
	}

	/**
	 * Plugins list: quick links.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public static function add_plugin_action_links( $links ) {
		array_unshift(
			$links,
			sprintf( '<a href="%s">%s</a>', esc_url( admin_url( 'edit.php?post_type=' . PPSG_Forms::POST_TYPE ) ), esc_html__( 'Forms', 'puppy-potty-schedule' ) ),
			sprintf( '<a href="%s">%s</a>', esc_url( self::page_url() ), esc_html__( 'Settings', 'puppy-potty-schedule' ) )
		);
		return $links;
	}

	/**
	 * Submenu Puppy Schedule → Settings.
	 */
	public static function register_settings_page() {
		add_submenu_page(
			'edit.php?post_type=' . PPSG_Forms::POST_TYPE,
			__( 'Puppy Potty Schedule Generator — Settings', 'puppy-potty-schedule' ),
			__( 'Settings', 'puppy-potty-schedule' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Registers sanitized option group.
	 */
	public static function register_settings() {
		register_setting(
			'ppsg_settings_group',
			'ppsg_settings',
			array(
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
			)
		);
	}

	/**
	 * Sanitizes admin settings.
	 *
	 * @param array $input Raw posted settings.
	 * @return array
	 */
	public static function sanitize_settings( $input ) {
		$input = is_array( $input ) ? $input : array();
		$age   = isset( $input['default_age_weeks'] ) ? absint( $input['default_age_weeks'] ) : 10;

		return array(
			'default_detail_url' => isset( $input['default_detail_url'] ) ? esc_url_raw( trim( $input['default_detail_url'] ) ) : '',
			'default_print_url'  => isset( $input['default_print_url'] ) ? esc_url_raw( trim( $input['default_print_url'] ) ) : '',
			'default_age_weeks'  => max( 8, min( 32, $age ? $age : 10 ) ),
			'load_google_fonts'  => ! empty( $input['load_google_fonts'] ) ? 1 : 0,
		);
	}

	/**
	 * Settings page.
	 */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$options      = PPSG_Schedule_Plugin::get_options();
		$fonts_forced = has_filter( 'ppsg_load_google_fonts' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Puppy Potty Schedule Generator — Settings', 'puppy-potty-schedule' ); ?></h1>

			<div class="notice notice-info inline">
				<p>
					<?php
					printf(
						/* translators: %s: link to the Schedule Forms list. */
						esc_html__( 'Create and configure forms in %s, then insert the “Puppy Schedule Form” block (pick the form) or paste the shortcode [puppy_potty_schedule id="…"].', 'puppy-potty-schedule' ),
						'<a href="' . esc_url( admin_url( 'edit.php?post_type=' . PPSG_Forms::POST_TYPE ) ) . '">' . esc_html__( 'Puppy Schedule → Schedule Forms', 'puppy-potty-schedule' ) . '</a>'
					);
					?>
				</p>
				<p>
					<?php esc_html_e( 'Legacy shortcodes still work (built-in texts):', 'puppy-potty-schedule' ); ?>
					<code>[puppy_potty_schedule mode="compact"]</code>
					<code>[puppy_potty_schedule mode="full"]</code>
					<code>[puppy_potty_schedule mode="page"]</code>
				</p>
			</div>

			<form method="post" action="options.php" style="max-width:820px;">
				<?php settings_fields( 'ppsg_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="ppsg_default_detail_url"><?php esc_html_e( 'Default full plan URL', 'puppy-potty-schedule' ); ?></label></th>
						<td>
							<input name="ppsg_settings[default_detail_url]" type="url" id="ppsg_default_detail_url" value="<?php echo esc_attr( $options['default_detail_url'] ); ?>" class="regular-text" placeholder="https://example.com/first-7-days-guide/#custom-schedule-builder" />
							<p class="description"><?php esc_html_e( 'Used by the “See Full Hour-by-Hour Plan & Print” button of compact forms that have no own URL (selected age & hours are passed along).', 'puppy-potty-schedule' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ppsg_default_print_url"><?php esc_html_e( 'Default print page URL', 'puppy-potty-schedule' ); ?></label></th>
						<td>
							<input name="ppsg_settings[default_print_url]" type="url" id="ppsg_default_print_url" value="<?php echo esc_attr( $options['default_print_url'] ); ?>" class="regular-text" placeholder="https://example.com/puppy-schedule-generator/" />
							<p class="description"><?php esc_html_e( 'Optional standalone page showing a “Page” layout form.', 'puppy-potty-schedule' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ppsg_default_age_weeks"><?php esc_html_e( 'Default puppy age (weeks)', 'puppy-potty-schedule' ); ?></label></th>
						<td>
							<input name="ppsg_settings[default_age_weeks]" type="number" min="8" max="32" id="ppsg_default_age_weeks" value="<?php echo esc_attr( (string) $options['default_age_weeks'] ); ?>" class="small-text" />
							<p class="description"><?php esc_html_e( 'Legacy shortcodes without id only. Forms have their own default age.', 'puppy-potty-schedule' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Typography (Google Fonts)', 'puppy-potty-schedule' ); ?></th>
						<td>
							<label for="ppsg_load_google_fonts">
								<input name="ppsg_settings[load_google_fonts]" type="checkbox" id="ppsg_load_google_fonts" value="1" <?php checked( 1, $options['load_google_fonts'] ); ?> />
								<?php esc_html_e( 'Load Fraunces & Plus Jakarta Sans from Google Fonts on pages showing a schedule (uncheck if your theme already loads them).', 'puppy-potty-schedule' ); ?>
							</label>
							<?php if ( $fonts_forced ) : ?>
								<p class="description"><?php esc_html_e( 'The active theme overrides this setting (filter ppsg_load_google_fonts).', 'puppy-potty-schedule' ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save Schedule Settings', 'puppy-potty-schedule' ) ); ?>
			</form>
		</div>
		<?php
	}
}
