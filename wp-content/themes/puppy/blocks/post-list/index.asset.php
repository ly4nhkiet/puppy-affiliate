<?php
/**
 * Dependencies của editor script (index.js viết thuần, không cần build).
 *
 * @package puppy
 */

return array(
	'dependencies' => array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-data', 'wp-core-data', 'wp-compose', 'wp-html-entities', 'puppy-block-editor' ),
	'version'      => filemtime( __DIR__ . '/index.js' ),
);
