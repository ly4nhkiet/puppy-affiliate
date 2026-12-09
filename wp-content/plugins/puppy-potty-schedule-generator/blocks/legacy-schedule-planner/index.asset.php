<?php
/**
 * Dependencies of the editor script (plain JS, no build step).
 *
 * @package puppy-potty-schedule
 */

return array(
	'dependencies' => array( 'wp-blocks', 'wp-element', 'wp-i18n', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-core-data', 'wp-server-side-render' ),
	'version'      => filemtime( __DIR__ . '/index.js' ),
);
