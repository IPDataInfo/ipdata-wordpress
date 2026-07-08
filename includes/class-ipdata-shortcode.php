<?php
/**
 * [ipdata_geo] shortcode + shared render logic used by the Gutenberg block.
 *
 * @package IPDataInfo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class IPData_Shortcode
 *
 * Renders the visitor's country/city/flag and security flags. All values
 * originate from the ipdata.info API response and are escaped on output.
 */
class IPData_Shortcode {

	/**
	 * Singleton instance.
	 *
	 * @var IPData_Shortcode|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return IPData_Shortcode
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Register the shortcode.
	 */
	public function init() {
		add_shortcode( 'ipdata_geo', array( $this, 'render_shortcode' ) );
	}

	/**
	 * Shortcode callback.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string Rendered HTML.
	 */
	public function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'show_country'  => 'true',
				'show_city'     => 'true',
				'show_flag'     => 'true',
				'show_security' => 'true',
			),
			$atts,
			'ipdata_geo'
		);

		return $this->render(
			array(
				'show_country'  => $this->to_bool( $atts['show_country'] ),
				'show_city'     => $this->to_bool( $atts['show_city'] ),
				'show_flag'     => $this->to_bool( $atts['show_flag'] ),
				'show_security' => $this->to_bool( $atts['show_security'] ),
			)
		);
	}

	/**
	 * Shared render used by both the shortcode and the block's server-side callback.
	 *
	 * @param array $options {
	 *     @type bool $show_country  Whether to show country name.
	 *     @type bool $show_city     Whether to show city name.
	 *     @type bool $show_flag     Whether to show the country flag emoji.
	 *     @type bool $show_security Whether to show proxy/VPN/Tor/hosting badges.
	 * }
	 * @return string Escaped HTML output.
	 */
	public function render( array $options ) {
		$data = IPData_Client::instance()->lookup();

		if ( is_wp_error( $data ) ) {
			return $this->render_notice( $data->get_error_message() );
		}

		$country = isset( $data['country'] ) ? (string) $data['country'] : '';
		$city    = isset( $data['city'] ) ? (string) $data['city'] : '';
		$emoji   = isset( $data['flag']['emoji'] ) ? (string) $data['flag']['emoji'] : '';

		$security = isset( $data['security'] ) && is_array( $data['security'] ) ? $data['security'] : array();

		$parts = array();

		if ( ! empty( $options['show_flag'] ) && '' !== $emoji ) {
			$parts[] = '<span class="ipdatainfo-flag">' . esc_html( $emoji ) . '</span>';
		}

		if ( ! empty( $options['show_city'] ) && '' !== $city ) {
			$parts[] = '<span class="ipdatainfo-city">' . esc_html( $city ) . '</span>';
		}

		if ( ! empty( $options['show_country'] ) && '' !== $country ) {
			$parts[] = '<span class="ipdatainfo-country">' . esc_html( $country ) . '</span>';
		}

		if ( empty( $parts ) ) {
			return $this->render_notice( __( 'No geolocation data available for this visitor.', 'ipdatainfo' ) );
		}

		$html  = '<div class="ipdatainfo-geo">';
		$html .= implode( ', ', $parts );

		if ( ! empty( $options['show_security'] ) && ! empty( $security ) ) {
			$html .= '<div class="ipdatainfo-security-badges">';
			$html .= $this->render_badge( __( 'Proxy', 'ipdatainfo' ), ! empty( $security['proxy'] ) );
			$html .= $this->render_badge( __( 'VPN', 'ipdatainfo' ), ! empty( $security['vpn'] ) );
			$html .= $this->render_badge( __( 'Tor', 'ipdatainfo' ), ! empty( $security['tor'] ) );
			$html .= $this->render_badge( __( 'Hosting', 'ipdatainfo' ), ! empty( $security['hosting'] ) );
			$html .= '</div>';
		}

		$html .= '</div>';

		return $html;
	}

	/**
	 * Render a single active/inactive security badge.
	 *
	 * @param string $label  Badge label.
	 * @param bool   $active Whether the flag is active for this visitor.
	 * @return string Escaped HTML.
	 */
	private function render_badge( $label, $active ) {
		$class = $active ? 'ipdatainfo-badge is-active' : 'ipdatainfo-badge';

		return sprintf(
			'<span class="%1$s">%2$s</span>',
			esc_attr( $class ),
			esc_html( $label )
		);
	}

	/**
	 * Render a graceful fallback notice instead of failing hard.
	 *
	 * @param string $message Human readable message (already plain text, will be escaped).
	 * @return string Escaped HTML.
	 */
	private function render_notice( $message ) {
		return '<p class="ipdatainfo-notice">' . esc_html( $message ) . '</p>';
	}

	/**
	 * Normalize a shortcode attribute string to a boolean.
	 *
	 * @param string $value Raw attribute value.
	 * @return bool
	 */
	private function to_bool( $value ) {
		return in_array( strtolower( (string) $value ), array( 'true', '1', 'yes' ), true );
	}
}
