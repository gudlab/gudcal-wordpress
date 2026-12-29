<?php
/**
 * Settings > GudCal.
 *
 * @package GudCal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin settings page.
 */
class GudCal_Settings {

	/**
	 * Hook registration.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_post_gudcal_save_settings', array( $this, 'handle_save' ) );
		add_action( 'wp_ajax_gudcal_test_connection', array( $this, 'ajax_test_connection' ) );
		add_action( 'admin_notices', array( $this, 'saved_notice' ) );
	}

	/**
	 * Add the settings page under Settings.
	 *
	 * @return void
	 */
	public function add_page() {
		add_options_page(
			__( 'GudCal', 'gudcal' ),
			__( 'GudCal', 'gudcal' ),
			'manage_options',
			'gudcal',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Settings form.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$username = GudCal_Options::get_username();
		$has_key  = GudCal_Options::has_api_key();
		$masked   = $has_key ? GudCal_Options::mask_api_key( GudCal_Options::get_api_key() ) : '';
		$action   = admin_url( 'admin-post.php' );
		$home_url = 'https://www.gudcal.com';
		$docs     = 'https://www.gudcal.com/docs/api';
		$keys_url = 'https://www.gudcal.com/dashboard/settings';
		?>
		<div class="wrap gudcal-settings">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<p>
				<?php
				echo wp_kses(
					sprintf(
						/* translators: 1: GudCal home URL, 2: API docs URL */
						__( 'This plugin is a thin connector. Booking calendars run on <a href="%1$s">GudCal</a>. An API key is optional and only used for read-only requests. See the <a href="%2$s">API reference</a>.', 'gudcal' ),
						esc_url( $home_url ),
						esc_url( $docs )
					),
					array(
						'a' => array(
							'href' => array(),
						),
					)
				);
				?>
			</p>
			<form method="post" action="<?php echo esc_url( $action ); ?>">
				<input type="hidden" name="action" value="gudcal_save_settings" />
				<?php wp_nonce_field( 'gudcal_save_settings' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">
							<label for="gudcal_username"><?php esc_html_e( 'Default username', 'gudcal' ); ?></label>
						</th>
						<td>
							<input
								type="text"
								class="regular-text"
								id="gudcal_username"
								name="gudcal_username"
								value="<?php echo esc_attr( $username ); ?>"
								autocomplete="off"
								spellcheck="false"
							/>
							<p class="description">
								<?php esc_html_e( 'Used when a block or shortcode does not set a username. Example: jane', 'gudcal' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="gudcal_api_key"><?php esc_html_e( 'API key', 'gudcal' ); ?></label>
						</th>
						<td>
							<?php if ( $has_key ) : ?>
								<p>
									<code><?php echo esc_html( $masked ); ?></code>
									<span class="description"><?php esc_html_e( 'A key is stored. Enter a new key to replace it.', 'gudcal' ); ?></span>
								</p>
							<?php endif; ?>
							<input
								type="password"
								class="regular-text"
								id="gudcal_api_key"
								name="gudcal_api_key"
								value=""
								autocomplete="new-password"
								placeholder="<?php echo $has_key ? esc_attr__( 'Leave blank to keep the current key', 'gudcal' ) : ''; ?>"
							/>
							<p class="description">
								<?php
								echo wp_kses(
									sprintf(
										/* translators: %s: GudCal dashboard settings URL */
										__( 'Optional. Create a key in <a href="%s">GudCal Dashboard → Settings → API Keys</a>. Embeds work without a key.', 'gudcal' ),
										esc_url( $keys_url )
									),
									array(
										'a' => array(
											'href' => array(),
										),
									)
								);
								?>
							</p>
							<div class="notice notice-warning inline gudcal-key-warning">
								<p>
									<?php esc_html_e( 'GudCal API keys are full-access (unscoped). This plugin only makes read-only GET requests (profile, event types, bookings), but anyone who obtains the key can change your GudCal account. Store a key only on a WordPress site you trust. The key is saved in the database with autoload off and is never sent to the browser.', 'gudcal' ); ?>
								</p>
							</div>
							<?php if ( $has_key ) : ?>
								<p>
									<label>
										<input type="checkbox" name="gudcal_clear_api_key" value="1" />
										<?php esc_html_e( 'Remove the stored API key', 'gudcal' ); ?>
									</label>
								</p>
							<?php endif; ?>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save settings', 'gudcal' ) ); ?>
			</form>

			<?php if ( $has_key ) : ?>
				<hr />
				<h2><?php esc_html_e( 'Test connection', 'gudcal' ); ?></h2>
				<p><?php esc_html_e( 'Calls GET /me on GudCal and shows the username on the account.', 'gudcal' ); ?></p>
				<p>
					<button type="button" class="button" id="gudcal-test-connection">
						<?php esc_html_e( 'Test connection', 'gudcal' ); ?>
					</button>
					<span id="gudcal-test-result" class="gudcal-test-result" aria-live="polite"></span>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Save handler.
	 *
	 * @return void
	 */
	public function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to manage these settings.', 'gudcal' ) );
		}

		check_admin_referer( 'gudcal_save_settings' );

		$username = '';
		if ( isset( $_POST['gudcal_username'] ) ) {
			$username = GudCal_Sanitizer::username( sanitize_text_field( wp_unslash( $_POST['gudcal_username'] ) ) );
		}
		GudCal_Options::set_username( $username );

		if ( isset( $_POST['gudcal_clear_api_key'] ) ) {
			GudCal_Options::delete_api_key();
		} elseif ( isset( $_POST['gudcal_api_key'] ) ) {
			$raw = sanitize_text_field( wp_unslash( $_POST['gudcal_api_key'] ) );
			if ( '' !== $raw ) {
				GudCal_Options::set_api_key( GudCal_Sanitizer::api_key( $raw ) );
			}
		}

		$redirect = add_query_arg(
			array(
				'page'             => 'gudcal',
				'settings-updated' => 'true',
			),
			admin_url( 'options-general.php' )
		);
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Admin-ajax connection test.
	 *
	 * @return void
	 */
	public function ajax_test_connection() {
		check_ajax_referer( 'gudcal_test_connection', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden.', 'gudcal' ) ), 403 );
		}

		$client = new GudCal_API_Client();
		$me     = $client->get_me( true );
		if ( is_wp_error( $me ) ) {
			wp_send_json_error( array( 'message' => $me->get_error_message() ) );
		}

		wp_send_json_success( array( 'username' => $me['username'] ) );
	}

	/**
	 * “Settings saved” notice on our page only.
	 *
	 * @return void
	 */
	public function saved_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'settings_page_gudcal' !== $screen->id ) {
			return;
		}
		if ( ! isset( $_GET['settings-updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Settings saved.', 'gudcal' ); ?></p>
		</div>
		<?php
	}
}
