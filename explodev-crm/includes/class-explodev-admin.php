<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ExploDev_CRM_Admin {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_post_explodev_crm_test', array( $this, 'handle_test_connection' ) );
	}

	public function register_menu() {
		add_options_page(
			__( 'ExploDev CRM', 'explodev-crm' ),
			__( 'ExploDev CRM', 'explodev-crm' ),
			'manage_options',
			'explodev-crm',
			array( $this, 'render_page' )
		);
	}

	public function register_settings() {
		register_setting(
			'explodev_crm_group',
			'explodev_crm_options',
			array( $this, 'sanitize_options' )
		);
	}

	public function sanitize_options( $input ) {
		$current = ExploDev_CRM_Client::get_options();
		$out     = array();

		$url = isset( $input['base_url'] ) ? esc_url_raw( trim( $input['base_url'] ) ) : ExploDev_CRM_Client::DEFAULT_BASE_URL;
		$out['base_url'] = ( 0 === strpos( $url, 'https://' ) ) ? untrailingslashit( $url ) : ExploDev_CRM_Client::DEFAULT_BASE_URL;

		$token = isset( $input['api_token'] ) ? sanitize_text_field( trim( $input['api_token'] ) ) : '';
		$out['api_token'] = '' !== $token ? $token : $current['api_token'];

		$country = isset( $input['default_country'] ) ? strtoupper( sanitize_text_field( $input['default_country'] ) ) : 'FR';
		$out['default_country'] = in_array( $country, array( 'FR', 'ES' ), true ) ? $country : 'FR';

		$out['enable_cf7']       = ! empty( $input['enable_cf7'] ) ? 1 : 0;
		$out['enable_wpforms']   = ! empty( $input['enable_wpforms'] ) ? 1 : 0;
		$out['enable_elementor'] = ! empty( $input['enable_elementor'] ) ? 1 : 0;
		$out['enable_woo']       = ! empty( $input['enable_woo'] ) ? 1 : 0;

		return $out;
	}

	public function handle_test_connection() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'explodev-crm' ) );
		}
		check_admin_referer( 'explodev_crm_test_action' );

		$res = ExploDev_CRM_Client::request( 'GET', '/dashboard' );
		if ( is_wp_error( $res ) ) {
			$status = 'error';
			$msg    = $res->get_error_message();
		} else {
			$status = 'success';
			$total  = isset( $res['stats']['total_prospects'] ) ? (int) $res['stats']['total_prospects'] : 0;
			/* translators: %d: total number of prospects in the ExploDev CRM workspace. */
			$msg    = sprintf( __( 'Connected to ExploDev CRM API v1 (%d prospects).', 'explodev-crm' ), $total );
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'            => 'explodev-crm',
					'explodev_status' => $status,
					'explodev_msg'    => rawurlencode( $msg ),
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$opts = ExploDev_CRM_Client::get_options();
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'ExploDev CRM — API v1 & Integrations', 'explodev-crm' ); ?></h1>
			<?php
			if ( isset( $_GET['explodev_status'], $_GET['explodev_msg'] ) ) {
				$cls = ( 'success' === $_GET['explodev_status'] ) ? 'notice-success' : 'notice-error';
				echo '<div class="notice ' . esc_attr( $cls ) . ' is-dismissible"><p>' . esc_html( rawurldecode( sanitize_text_field( wp_unslash( $_GET['explodev_msg'] ) ) ) ) . '</p></div>';
			}
			?>
			<form method="post" action="options.php">
				<?php settings_fields( 'explodev_crm_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="explodev_base_url"><?php esc_html_e( 'ExploDev CRM URL', 'explodev-crm' ); ?></label></th>
						<td><input type="url" id="explodev_base_url" name="explodev_crm_options[base_url]" value="<?php echo esc_attr( $opts['base_url'] ); ?>" class="regular-text" required /></td>
					</tr>
					<tr>
						<th scope="row"><label for="explodev_api_token"><?php esc_html_e( 'Bearer API Token', 'explodev-crm' ); ?></label></th>
						<td>
							<input type="password" id="explodev_api_token" name="explodev_crm_options[api_token]" value="" placeholder="<?php echo ! empty( $opts['api_token'] ) ? esc_attr__( 'Saved (leave blank to keep)', 'explodev-crm' ) : ''; ?>" class="regular-text" autocomplete="off" />
							<p class="description"><?php esc_html_e( 'Generate a Bearer token (crm:read + crm:write) at https://crm.explodev.dev/integrations.', 'explodev-crm' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="explodev_country"><?php esc_html_e( 'Default Country', 'explodev-crm' ); ?></label></th>
						<td>
							<select id="explodev_country" name="explodev_crm_options[default_country]">
								<option value="FR" <?php selected( $opts['default_country'], 'FR' ); ?>>France (FR)</option>
								<option value="ES" <?php selected( $opts['default_country'], 'ES' ); ?>>Spain (ES)</option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Automatic Sync Hooks', 'explodev-crm' ); ?></th>
						<td>
							<label><input type="checkbox" name="explodev_crm_options[enable_cf7]" value="1" <?php checked( $opts['enable_cf7'], 1 ); ?> /> Contact Form 7</label><br/>
							<label><input type="checkbox" name="explodev_crm_options[enable_wpforms]" value="1" <?php checked( $opts['enable_wpforms'], 1 ); ?> /> WPForms</label><br/>
							<label><input type="checkbox" name="explodev_crm_options[enable_elementor]" value="1" <?php checked( $opts['enable_elementor'], 1 ); ?> /> Elementor Pro Forms</label><br/>
							<label><input type="checkbox" name="explodev_crm_options[enable_woo]" value="1" <?php checked( $opts['enable_woo'], 1 ); ?> /> WooCommerce Orders (Prospect + Pipeline Deal)</label>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<hr/>
			<h2><?php esc_html_e( 'Connection Test', 'explodev-crm' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="explodev_crm_test" />
				<?php wp_nonce_field( 'explodev_crm_test_action' ); ?>
				<?php submit_button( __( 'Test ExploDev Connection', 'explodev-crm' ), 'secondary', 'submit', false ); ?>
			</form>

			<hr/>
			<h2><?php esc_html_e( 'Built-in Lead Form Shortcode', 'explodev-crm' ); ?></h2>
			<p><?php esc_html_e( 'Use the shortcode below on any page or post to capture leads directly into ExploDev CRM with GDPR consent:', 'explodev-crm' ); ?></p>
			<code>[explodev_crm_form]</code>
		</div>
		<?php
	}
}
