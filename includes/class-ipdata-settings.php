<?php
/**
 * Settings API page: Settings > IPData.info.
 *
 * @package IPDataInfo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class IPData_Settings
 *
 * Registers the plugin options page and sanitizes all persisted settings.
 * The API key is stored server-side only and is never echoed into
 * front-end HTML.
 */
class IPData_Settings {

	/**
	 * Singleton instance.
	 *
	 * @var IPData_Settings|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return IPData_Settings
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
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Return the persisted settings merged with defaults.
	 *
	 * @return array{
	 *     api_key: string,
	 *     cache_ttl: int,
	 *     trust_proxy_header: bool,
	 *     country_rule_mode: string,
	 *     country_codes: string,
	 *     redirect_url: string
	 * }
	 */
	public static function get_settings() {
		$defaults = array(
			'api_key'            => '',
			'cache_ttl'          => HOUR_IN_SECONDS * 6,
			'trust_proxy_header' => false,
			'country_rule_mode'  => 'off',
			'country_codes'      => '',
			'redirect_url'       => '',
		);

		$saved = get_option( IPDATAINFO_OPTION_KEY, array() );

		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		return wp_parse_args( $saved, $defaults );
	}

	/**
	 * Add the "Settings > IPData.info" admin page.
	 */
	public function add_settings_page() {
		add_options_page(
			__( 'IPData.info', 'ipdatainfo' ),
			__( 'IPData.info', 'ipdatainfo' ),
			'manage_options',
			'ipdatainfo-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register the settings, sections and fields via the Settings API.
	 */
	public function register_settings() {
		register_setting(
			'ipdatainfo_settings_group',
			IPDATAINFO_OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => array(),
			)
		);

		add_settings_section(
			'ipdatainfo_main_section',
			__( 'IPData.info API Settings', 'ipdatainfo' ),
			array( $this, 'render_section_intro' ),
			'ipdatainfo-settings'
		);

		add_settings_field(
			'api_key',
			__( 'API Key (optional)', 'ipdatainfo' ),
			array( $this, 'render_api_key_field' ),
			'ipdatainfo-settings',
			'ipdatainfo_main_section'
		);

		add_settings_field(
			'cache_ttl',
			__( 'Cache TTL (seconds)', 'ipdatainfo' ),
			array( $this, 'render_cache_ttl_field' ),
			'ipdatainfo-settings',
			'ipdatainfo_main_section'
		);

		add_settings_field(
			'trust_proxy_header',
			__( 'Trust X-Forwarded-For header', 'ipdatainfo' ),
			array( $this, 'render_trust_proxy_field' ),
			'ipdatainfo-settings',
			'ipdatainfo_main_section'
		);

		add_settings_field(
			'country_rule',
			__( 'Country Rule', 'ipdatainfo' ),
			array( $this, 'render_country_rule_field' ),
			'ipdatainfo-settings',
			'ipdatainfo_main_section'
		);
	}

	/**
	 * Sanitize all settings fields on save.
	 *
	 * @param array $input Raw posted settings.
	 * @return array Sanitized settings.
	 */
	public function sanitize_settings( $input ) {
		$existing = self::get_settings();

		if ( ! is_array( $input ) ) {
			return $existing;
		}

		$output = array();

		$output['api_key'] = isset( $input['api_key'] )
			? sanitize_text_field( wp_unslash( $input['api_key'] ) )
			: $existing['api_key'];

		$output['cache_ttl'] = isset( $input['cache_ttl'] )
			? max( 60, absint( $input['cache_ttl'] ) )
			: $existing['cache_ttl'];

		$output['trust_proxy_header'] = ! empty( $input['trust_proxy_header'] );

		$allowed_modes             = array( 'off', 'allow', 'block' );
		$mode                      = isset( $input['country_rule_mode'] ) ? sanitize_text_field( wp_unslash( $input['country_rule_mode'] ) ) : 'off';
		$output['country_rule_mode'] = in_array( $mode, $allowed_modes, true ) ? $mode : 'off';

		$codes = isset( $input['country_codes'] ) ? sanitize_text_field( wp_unslash( $input['country_codes'] ) ) : '';
		// Keep only comma-separated 2-letter alpha codes.
		$codes_list           = array_filter( array_map( 'trim', explode( ',', strtoupper( $codes ) ) ) );
		$codes_list           = array_filter(
			$codes_list,
			function ( $code ) {
				return (bool) preg_match( '/^[A-Z]{2}$/', $code );
			}
		);
		$output['country_codes'] = implode( ',', $codes_list );

		$output['redirect_url'] = isset( $input['redirect_url'] )
			? esc_url_raw( wp_unslash( $input['redirect_url'] ) )
			: '';

		return $output;
	}

	/**
	 * Render the settings section intro text.
	 */
	public function render_section_intro() {
		echo '<p>' . esc_html__( 'Configure how this site talks to the external ipdata.info geolocation API. The visitor\'s IP address is sent to ipdata.info to resolve location and security data.', 'ipdatainfo' ) . '</p>';
	}

	/**
	 * Render the API key field (password input, never pre-filled with plaintext markup risk).
	 */
	public function render_api_key_field() {
		$settings = self::get_settings();
		?>
		<input
			type="password"
			name="<?php echo esc_attr( IPDATAINFO_OPTION_KEY ); ?>[api_key]"
			value="<?php echo esc_attr( $settings['api_key'] ); ?>"
			class="regular-text"
			autocomplete="off"
		/>
		<p class="description">
			<?php
			printf(
				/* translators: %s: link to ipdata.info register page */
				esc_html__( 'Optional. Leave blank to use the free tier (50 req/min, no key required). Get a free key at %s.', 'ipdatainfo' ),
				'<a href="https://ipdata.info/register" target="_blank" rel="noopener noreferrer">ipdata.info/register</a>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static trusted markup.
			);
			?>
		</p>
		<?php
	}

	/**
	 * Render the cache TTL field.
	 */
	public function render_cache_ttl_field() {
		$settings = self::get_settings();
		?>
		<input
			type="number"
			min="60"
			step="60"
			name="<?php echo esc_attr( IPDATAINFO_OPTION_KEY ); ?>[cache_ttl]"
			value="<?php echo esc_attr( $settings['cache_ttl'] ); ?>"
			class="small-text"
		/>
		<p class="description"><?php esc_html_e( 'How long to cache a lookup per visitor IP. Default: 21600 (6 hours).', 'ipdatainfo' ); ?></p>
		<?php
	}

	/**
	 * Render the trust-proxy-header checkbox.
	 */
	public function render_trust_proxy_field() {
		$settings = self::get_settings();
		?>
		<label>
			<input
				type="checkbox"
				name="<?php echo esc_attr( IPDATAINFO_OPTION_KEY ); ?>[trust_proxy_header]"
				value="1"
				<?php checked( ! empty( $settings['trust_proxy_header'] ) ); ?>
			/>
			<?php esc_html_e( 'Use the X-Forwarded-For header instead of REMOTE_ADDR (only enable if your site is behind a trusted proxy/CDN that sets this header).', 'ipdatainfo' ); ?>
		</label>
		<?php
	}

	/**
	 * Render the country allow/block rule fields.
	 */
	public function render_country_rule_field() {
		$settings = self::get_settings();
		?>
		<select name="<?php echo esc_attr( IPDATAINFO_OPTION_KEY ); ?>[country_rule_mode]">
			<option value="off" <?php selected( $settings['country_rule_mode'], 'off' ); ?>><?php esc_html_e( 'Off', 'ipdatainfo' ); ?></option>
			<option value="allow" <?php selected( $settings['country_rule_mode'], 'allow' ); ?>><?php esc_html_e( 'Allow only listed countries', 'ipdatainfo' ); ?></option>
			<option value="block" <?php selected( $settings['country_rule_mode'], 'block' ); ?>><?php esc_html_e( 'Block listed countries', 'ipdatainfo' ); ?></option>
		</select>
		<p>
			<label>
				<?php esc_html_e( 'Country codes (comma separated, e.g. US,GB,DE):', 'ipdatainfo' ); ?><br />
				<input
					type="text"
					name="<?php echo esc_attr( IPDATAINFO_OPTION_KEY ); ?>[country_codes]"
					value="<?php echo esc_attr( $settings['country_codes'] ); ?>"
					class="regular-text"
				/>
			</label>
		</p>
		<p>
			<label>
				<?php esc_html_e( 'Redirect URL (visitors affected by the rule are redirected here; leave blank to show a 403 message instead):', 'ipdatainfo' ); ?><br />
				<input
					type="url"
					name="<?php echo esc_attr( IPDATAINFO_OPTION_KEY ); ?>[redirect_url]"
					value="<?php echo esc_attr( $settings['redirect_url'] ); ?>"
					class="regular-text"
				/>
			</label>
		</p>
		<?php
	}

	/**
	 * Render the full settings page (form + Settings API sections/fields).
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'IPData.info Geolocation', 'ipdatainfo' ); ?></h1>
			<p>
				<?php
				printf(
					/* translators: %s: privacy policy link */
					esc_html__( 'This plugin sends visitor IP addresses to the external ipdata.info API to resolve geolocation data. See the %s.', 'ipdatainfo' ),
					'<a href="https://ipdata.info/privacy" target="_blank" rel="noopener noreferrer">' . esc_html__( 'ipdata.info privacy policy', 'ipdatainfo' ) . '</a>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static trusted markup.
				);
				?>
			</p>
			<form action="options.php" method="post">
				<?php
				settings_fields( 'ipdatainfo_settings_group' );
				do_settings_sections( 'ipdatainfo-settings' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}
}
