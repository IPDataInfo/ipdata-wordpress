<?php
/**
 * Opt-in country allow/block + redirect guard.
 *
 * @package IPDataInfo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class IPData_Geo_Guard
 *
 * Hooks `template_redirect` to enforce an admin-configured country
 * allow-list or block-list, redirecting (or showing a 403) affected
 * visitors. Disabled by default (country_rule_mode = "off").
 */
class IPData_Geo_Guard {

	/**
	 * Singleton instance.
	 *
	 * @var IPData_Geo_Guard|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return IPData_Geo_Guard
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
		add_action( 'template_redirect', array( $this, 'maybe_enforce_rule' ) );
	}

	/**
	 * Check the visitor's country against the configured rule and
	 * redirect/block when applicable. No-ops when the rule is off, when
	 * running in the admin, or for logged-in administrators (to avoid
	 * locking out site owners).
	 */
	public function maybe_enforce_rule() {
		$settings = IPData_Settings::get_settings();

		if ( 'off' === $settings['country_rule_mode'] || empty( $settings['country_codes'] ) ) {
			return;
		}

		if ( is_admin() || current_user_can( 'manage_options' ) ) {
			return;
		}

		$data = IPData_Client::instance()->lookup();

		if ( is_wp_error( $data ) || empty( $data['country_code'] ) ) {
			// Fail open: never block a visitor when the API is unreachable
			// or the country cannot be determined.
			return;
		}

		$visitor_country = strtoupper( (string) $data['country_code'] );
		$configured_codes = array_filter( array_map( 'trim', explode( ',', $settings['country_codes'] ) ) );
		$is_listed         = in_array( $visitor_country, $configured_codes, true );

		$should_block = ( 'block' === $settings['country_rule_mode'] && $is_listed )
			|| ( 'allow' === $settings['country_rule_mode'] && ! $is_listed );

		if ( ! $should_block ) {
			return;
		}

		if ( ! empty( $settings['redirect_url'] ) ) {
			wp_safe_redirect( esc_url_raw( $settings['redirect_url'] ), 302 );
			exit;
		}

		wp_die(
			esc_html__( 'Access to this site is not available from your region.', 'ipdatainfo' ),
			esc_html__( 'Access Restricted', 'ipdatainfo' ),
			array( 'response' => 403 )
		);
	}
}
