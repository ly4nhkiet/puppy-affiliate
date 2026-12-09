<?php
/**
 * Plugin Name:       Puppy Potty Schedule Generator
 * Plugin URI:        https://puppypottytraining.net/
 * Description:       Beginner-friendly, veterinary-aligned daily puppy potty, feeding, and nap schedule builder. Create forms in Puppy Schedule → Schedule Forms and show them with the “Puppy Schedule Form” block or the [puppy_potty_schedule id="…"] shortcode.
 * Version:           1.1.0
 * Requires at least: 6.1
 * Requires PHP:      7.4
 * Author:            PuppyPottyTraining.net
 * Author URI:        https://puppypottytraining.net/
 * License:           GPL v2 or later
 * Text Domain:       puppy-potty-schedule
 *
 * @package puppy-potty-schedule
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PPSG_VERSION', '1.1.0' );
define( 'PPSG_PLUGIN_FILE', __FILE__ );
define( 'PPSG_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PPSG_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once PPSG_PLUGIN_DIR . 'includes/class-ppsg-forms.php';
require_once PPSG_PLUGIN_DIR . 'includes/class-ppsg-schedule-plugin.php';
require_once PPSG_PLUGIN_DIR . 'includes/class-ppsg-settings.php';
require_once PPSG_PLUGIN_DIR . 'includes/class-ppsg-blocks.php';

PPSG_Forms::init();
PPSG_Schedule_Plugin::init();
PPSG_Settings::init();
PPSG_Blocks::init();
