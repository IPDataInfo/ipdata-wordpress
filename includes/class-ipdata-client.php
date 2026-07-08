<?php
/**
 * Thin wp_remote_get() wrapper around the ipdata.info lookup endpoint.
 *
 * @package IPDataInfo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class IPData_Client
 *
 * Resolves the current visitor's IP address and fetches the geolocation +
 * security record from ipdata.info, with per-IP transient caching so a
 * high-traffic site does not exceed the free-tier rate limit.
 */
class IPData_Client {

	/**
	 * Singleton instance.
	 *
	 * @var IPData_Client|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return IPData_Client
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Resolve the current visitor's IP address.
	 *
	 * Defaults to REMOTE_ADDR. If the "trust proxy header" setting is
	 * enabled, the left-most valid IP from X-Forwarded-For is used instead
	 * (site admin opts in only when they know their CDN/proxy sets it).
	 *
	 * @return string Sanitized IP address, or empty string if none found.
	 */
	public function get_visitor_ip() {
		$remote_addr = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		$settings = IPData_Settings::get_settings();

		if ( empty( $settings['trust_proxy_header'] ) ) {
			return $this->is_valid_ip( $remote_addr ) ? $remote_addr : '';
		}

		if ( empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			return $this->is_valid_ip( $remote_addr ) ? $remote_addr : '';
		}

		$forwarded_for = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) );
		$candidates    = array_map( 'trim', explode( ',', $forwarded_for ) );

		foreach ( $candidates as $candidate ) {
			if ( $this->is_valid_ip( $candidate ) ) {
				return $candidate;
			}
		}

		return $this->is_valid_ip( $remote_addr ) ? $remote_addr : '';
	}

	/**
	 * Validate a string as a public/well-formed IP address.
	 *
	 * @param string $ip Candidate IP.
	 * @return bool
	 */
	private function is_valid_ip( $ip ) {
		return (bool) filter_var( $ip, FILTER_VALIDATE_IP );
	}

	/**
	 * Look up a record for the given IP (defaults to the current visitor).
	 *
	 * Results are cached in a transient keyed by IP for the configured TTL
	 * to avoid hitting the free-tier rate limit on repeat page views.
	 *
	 * @param string $ip Optional IP address to look up.
	 * @return array|WP_Error Decoded response array, or WP_Error on failure.
	 */
	public function lookup( $ip = '' ) {
		if ( '' === $ip ) {
			$ip = $this->get_visitor_ip();
		}

		if ( ! $this->is_valid_ip( $ip ) ) {
			return new WP_Error( 'ipdatainfo_invalid_ip', __( 'Unable to determine a valid visitor IP address.', 'ipdatainfo' ) );
		}

		$settings   = IPData_Settings::get_settings();
		$cache_key  = 'ipdatainfo_' . md5( $ip );
		$cached     = get_transient( $cache_key );

		if ( false !== $cached ) {
			return $cached;
		}

		$args = array(
			'timeout' => 10,
			'headers' => array(
				'User-Agent' => 'ipdata-wordpress/' . IPDATAINFO_VERSION,
			),
		);

		if ( ! empty( $settings['api_key'] ) ) {
			$args['headers']['X-Api-Key'] = $settings['api_key'];
		}

		$url      = IPDATAINFO_API_BASE . '/json/' . rawurlencode( $ip );
		$response = wp_remote_get( $url, $args );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( $code < 200 || $code >= 300 || ! is_array( $data ) ) {
			$message = is_array( $data ) && ! empty( $data['error'] )
				? sanitize_text_field( $data['error'] )
				: __( 'ipdata.info returned an unexpected response.', 'ipdatainfo' );

			return new WP_Error( 'ipdatainfo_api_error', $message, array( 'status' => $code ) );
		}

		$ttl = isset( $settings['cache_ttl'] ) ? absint( $settings['cache_ttl'] ) : HOUR_IN_SECONDS * 6;
		set_transient( $cache_key, $data, max( $ttl, 60 ) );

		return $data;
	}
}
