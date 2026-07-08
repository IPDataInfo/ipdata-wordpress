<?php
/**
 * Script dependency manifest for assets/js/ipdata-block-editor.js.
 *
 * Read automatically by register_block_type() (via block.json's
 * "editorScript") so the block editor script is enqueued with its
 * required WordPress packages already loaded.
 *
 * @package IPDataInfo
 */

defined( 'ABSPATH' ) || exit;

return array(
	'dependencies' => array(
		'wp-blocks',
		'wp-element',
		'wp-block-editor',
		'wp-components',
		'wp-server-side-render',
		'wp-i18n',
	),
	'version'      => IPDATAINFO_VERSION,
);
