<?php
/**
 * Server-rendered `ipdata/geo` Gutenberg block.
 *
 * @package IPDataInfo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class IPData_Block
 *
 * Registers the block from block.json and reuses IPData_Shortcode::render()
 * as the server-side render callback, so no build step / React bundle is
 * required.
 */
class IPData_Block {

	/**
	 * Singleton instance.
	 *
	 * @var IPData_Block|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return IPData_Block
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Register WordPress hooks.
	 */
	public function init() {
		add_action( 'init', array( $this, 'register_block' ) );
	}

	/**
	 * Register the block type using metadata from block.json.
	 */
	public function register_block() {
		register_block_type(
			IPDATAINFO_PLUGIN_DIR . 'block.json',
			array(
				'render_callback' => array( $this, 'render_block' ),
			)
		);
	}

	/**
	 * Server-side render callback for the block.
	 *
	 * @param array $attributes Block attributes as defined in block.json.
	 * @return string Escaped HTML.
	 */
	public function render_block( $attributes ) {
		$options = array(
			'show_country'  => ! empty( $attributes['showCountry'] ),
			'show_city'     => ! empty( $attributes['showCity'] ),
			'show_flag'     => ! empty( $attributes['showFlag'] ),
			'show_security' => ! empty( $attributes['showSecurity'] ),
		);

		return IPData_Shortcode::instance()->render( $options );
	}
}
