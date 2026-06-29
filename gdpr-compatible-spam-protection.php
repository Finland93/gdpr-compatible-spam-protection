<?php
/**
 * Plugin Name: GDPR Compatible Spam Protection
 * Plugin URI: https://github.com/Finland93/gdpr-compatible-spam-protection
 * Description: GDPR-friendly, cookieless spam protection for comments, login, registration, lost password and WooCommerce using Cloudflare Turnstile and a honeypot. No tracking cookies, no consent banner required.
 * Version: 1.0
 * Requires at least: 5.0
 * Requires PHP: 7.4
 * Author: Finland93
 * Author URI: https://github.com/Finland93
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: gdpr-compatible-spam-protection
 */

defined( 'ABSPATH' ) || exit;

define( 'GDPR_CSP_FILE', __FILE__ );
define( 'GDPR_CSP_VERSION', '1.0' );

class GDPR_Compatible_Spam_Protection {

	const OPTION = 'gdpr_csp_settings';

	private static $instance = null;
	private $settings;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->settings = $this->get_settings();

		// Admin
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( GDPR_CSP_FILE ), array( $this, 'settings_link' ) );

		// Protection
		$this->init_protection();
	}

	/* ===================================================================
	 * Settings storage
	 * =================================================================== */

	private function defaults() {
		return array(
			'site_key'             => '',
			'secret_key'           => '',
			'protect_comments'     => 0,
			'protect_login'        => 0,
			'protect_registration' => 0,
			'protect_lostpassword' => 0,
			'protect_woocommerce'  => 0,
			'enable_honeypot'      => 1,
			'remove_url_field'     => 0,
			'skip_logged_in'       => 1,
			'fail_open'            => 1,
			'widget_theme'         => 'auto',
			'widget_language'      => 'auto',
		);
	}

	private function get_settings() {
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, $this->defaults() );
	}

	private function opt( $key ) {
		return isset( $this->settings[ $key ] ) ? $this->settings[ $key ] : '';
	}

	private function turnstile_ready() {
		return '' !== $this->opt( 'site_key' ) && '' !== $this->opt( 'secret_key' );
	}

	/* ===================================================================
	 * Admin: settings page
	 * =================================================================== */

	public function add_settings_page() {
		add_options_page(
			__( 'GDPR Spam Protection', 'gdpr-compatible-spam-protection' ),
			__( 'GDPR Spam Protection', 'gdpr-compatible-spam-protection' ),
			'manage_options',
			'gdpr-csp',
			array( $this, 'render_settings_page' )
		);
	}

	public function register_settings() {
		register_setting(
			'gdpr_csp_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
			)
		);
	}

	public function sanitize( $input ) {
		$out = array();

		$out['site_key']   = isset( $input['site_key'] ) ? sanitize_text_field( $input['site_key'] ) : '';
		$out['secret_key'] = isset( $input['secret_key'] ) ? sanitize_text_field( $input['secret_key'] ) : '';

		$theme               = isset( $input['widget_theme'] ) ? $input['widget_theme'] : 'auto';
		$out['widget_theme'] = in_array( $theme, array( 'auto', 'light', 'dark' ), true ) ? $theme : 'auto';

		$out['widget_language'] = isset( $input['widget_language'] ) ? sanitize_text_field( $input['widget_language'] ) : 'auto';

		$bools = array(
			'protect_comments',
			'protect_login',
			'protect_registration',
			'protect_lostpassword',
			'protect_woocommerce',
			'enable_honeypot',
			'remove_url_field',
			'skip_logged_in',
			'fail_open',
		);
		foreach ( $bools as $key ) {
			$out[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
		}

		return $out;
	}

	public function settings_link( $links ) {
		$url  = admin_url( 'options-general.php?page=gdpr-csp' );
		$link = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'gdpr-compatible-spam-protection' ) . '</a>';
		array_unshift( $links, $link );
		return $links;
	}

	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s  = $this->settings;
		$wc = class_exists( 'WooCommerce' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'GDPR Compatible Spam Protection', 'gdpr-compatible-spam-protection' ); ?></h1>
			<p>
				<?php esc_html_e( 'Cookieless, GDPR-friendly spam protection using Cloudflare Turnstile and a honeypot.', 'gdpr-compatible-spam-protection' ); ?>
				<a href="https://dash.cloudflare.com/?to=/:account/turnstile" target="_blank" rel="noopener"><?php esc_html_e( 'Get your Turnstile keys here.', 'gdpr-compatible-spam-protection' ); ?></a>
			</p>

			<form method="post" action="options.php">
				<?php settings_fields( 'gdpr_csp_group' ); ?>

				<h2><?php esc_html_e( 'Cloudflare Turnstile keys', 'gdpr-compatible-spam-protection' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="gdpr_csp_site_key"><?php esc_html_e( 'Site Key', 'gdpr-compatible-spam-protection' ); ?></label></th>
						<td><input name="<?php echo esc_attr( self::OPTION ); ?>[site_key]" id="gdpr_csp_site_key" type="text" class="regular-text" value="<?php echo esc_attr( $s['site_key'] ); ?>" autocomplete="off"></td>
					</tr>
					<tr>
						<th scope="row"><label for="gdpr_csp_secret_key"><?php esc_html_e( 'Secret Key', 'gdpr-compatible-spam-protection' ); ?></label></th>
						<td>
							<input name="<?php echo esc_attr( self::OPTION ); ?>[secret_key]" id="gdpr_csp_secret_key" type="password" class="regular-text" value="<?php echo esc_attr( $s['secret_key'] ); ?>" autocomplete="new-password">
							<p class="description"><?php esc_html_e( 'Keep the secret key private. Honeypot and the comment URL-field removal also work without these keys.', 'gdpr-compatible-spam-protection' ); ?></p>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Where to apply Turnstile', 'gdpr-compatible-spam-protection' ); ?></h2>
				<table class="form-table" role="presentation">
					<?php
					$this->checkbox_row( 'protect_comments', __( 'Comment form', 'gdpr-compatible-spam-protection' ) );
					$this->checkbox_row( 'protect_login', __( 'Login form (wp-login.php)', 'gdpr-compatible-spam-protection' ) );
					$this->checkbox_row( 'protect_registration', __( 'Registration form', 'gdpr-compatible-spam-protection' ) );
					$this->checkbox_row( 'protect_lostpassword', __( 'Lost password form', 'gdpr-compatible-spam-protection' ) );
					$this->checkbox_row(
						'protect_woocommerce',
						__( 'WooCommerce login & registration', 'gdpr-compatible-spam-protection' ),
						$wc ? '' : __( 'WooCommerce is not active.', 'gdpr-compatible-spam-protection' )
					);
					?>
				</table>

				<h2><?php esc_html_e( 'Comment options', 'gdpr-compatible-spam-protection' ); ?></h2>
				<table class="form-table" role="presentation">
					<?php
					$this->checkbox_row( 'enable_honeypot', __( 'Add a honeypot field to the comment form', 'gdpr-compatible-spam-protection' ) );
					$this->checkbox_row( 'remove_url_field', __( 'Remove the website (URL) field from comments', 'gdpr-compatible-spam-protection' ), __( 'Prevents backlink spam.', 'gdpr-compatible-spam-protection' ) );
					$this->checkbox_row( 'skip_logged_in', __( 'Skip Turnstile for logged-in users on comments', 'gdpr-compatible-spam-protection' ) );
					?>
				</table>

				<h2><?php esc_html_e( 'Appearance', 'gdpr-compatible-spam-protection' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="gdpr_csp_theme"><?php esc_html_e( 'Widget theme', 'gdpr-compatible-spam-protection' ); ?></label></th>
						<td>
							<select name="<?php echo esc_attr( self::OPTION ); ?>[widget_theme]" id="gdpr_csp_theme">
								<?php foreach ( array( 'auto', 'light', 'dark' ) as $theme ) : ?>
									<option value="<?php echo esc_attr( $theme ); ?>" <?php selected( $s['widget_theme'], $theme ); ?>><?php echo esc_html( $theme ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="gdpr_csp_lang"><?php esc_html_e( 'Widget language', 'gdpr-compatible-spam-protection' ); ?></label></th>
						<td>
							<input name="<?php echo esc_attr( self::OPTION ); ?>[widget_language]" id="gdpr_csp_lang" type="text" value="<?php echo esc_attr( $s['widget_language'] ); ?>" class="small-text">
							<p class="description"><?php esc_html_e( 'Use "auto", or a code such as "fi" or "en".', 'gdpr-compatible-spam-protection' ); ?></p>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Advanced', 'gdpr-compatible-spam-protection' ); ?></h2>
				<table class="form-table" role="presentation">
					<?php
					$this->checkbox_row(
						'fail_open',
						__( 'Fail open if Cloudflare cannot be reached', 'gdpr-compatible-spam-protection' ),
						__( 'If checked, submissions are allowed through to moderation when the verification server is unreachable, instead of being blocked.', 'gdpr-compatible-spam-protection' )
					);
					?>
				</table>

				<p class="description">
					<?php esc_html_e( 'Lockout safety: to disable login/registration protection from outside the dashboard, define the constant GDPR_CSP_DISABLE_LOGIN as true in wp-config.php.', 'gdpr-compatible-spam-protection' ); ?>
				</p>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	private function checkbox_row( $key, $label, $desc = '' ) {
		?>
		<tr>
			<th scope="row"><?php echo esc_html( $label ); ?></th>
			<td>
				<label>
					<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( $this->opt( $key ), 1 ); ?>>
					<?php esc_html_e( 'Enabled', 'gdpr-compatible-spam-protection' ); ?>
				</label>
				<?php if ( $desc ) : ?>
					<p class="description"><?php echo esc_html( $desc ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/* ===================================================================
	 * Shared helpers
	 * =================================================================== */

	private function remote_ip() {
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	}

	private function widget_html() {
		return '<div class="cf-turnstile" '
			. 'data-sitekey="' . esc_attr( $this->opt( 'site_key' ) ) . '" '
			. 'data-theme="' . esc_attr( $this->opt( 'widget_theme' ) ) . '" '
			. 'data-language="' . esc_attr( $this->opt( 'widget_language' ) ) . '" '
			. 'data-refresh-expired="auto" '
			. 'style="margin:12px 0;"></div>';
	}

	public function enqueue_script() {
		// phpcs:disable PluginCheck.CodeAnalysis.EnqueuedResourceOffloading.OffloadedContent, PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Cloudflare Turnstile is a third-party CAPTCHA service; its api.js is a live endpoint that must be served from challenges.cloudflare.com and cannot be bundled locally. Disclosed in readme.txt under "External services".
		wp_enqueue_script(
			'cf-turnstile',
			'https://challenges.cloudflare.com/turnstile/v0/api.js',
			array(),
			GDPR_CSP_VERSION,
			true
		);
		// phpcs:enable PluginCheck.CodeAnalysis.EnqueuedResourceOffloading.OffloadedContent, PluginCheck.CodeAnalysis.Offloading.OffloadedContent
	}

	private function message() {
		return esc_html__( 'Spam protection check failed. Please try again, and make sure JavaScript is enabled.', 'gdpr-compatible-spam-protection' );
	}

	/**
	 * Verify the Turnstile token from the current POST request.
	 * Returns true on success (or fail-open on network error), false on spam.
	 */
	private function verify_token() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Token from a core/WooCommerce form (comment, login, registration); these flows carry no plugin nonce. The Turnstile token itself is the anti-bot proof and is validated server-side below.
		$token = isset( $_POST['cf-turnstile-response'] ) ? sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ) ) : '';

		if ( '' === $token ) {
			return false;
		}

		$response = wp_remote_post(
			'https://challenges.cloudflare.com/turnstile/v0/siteverify',
			array(
				'timeout' => 10,
				'body'    => array(
					'secret'   => $this->opt( 'secret_key' ),
					'response' => $token,
					'remoteip' => $this->remote_ip(),
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return ! empty( $this->opt( 'fail_open' ) );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		return ! empty( $body['success'] );
	}

	private function is_protected_login_context() {
		if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
			return false;
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return false;
		}
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return false;
		}
		if ( defined( 'GDPR_CSP_DISABLE_LOGIN' ) && GDPR_CSP_DISABLE_LOGIN ) {
			return false;
		}
		return true;
	}

	public function echo_widget() {
		echo $this->widget_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup is built with esc_attr() internally.
	}

	/* ===================================================================
	 * Protection hooks
	 * =================================================================== */

	private function init_protection() {

		// Scripts.
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_front' ) );
		add_action( 'login_enqueue_scripts', array( $this, 'maybe_enqueue_login' ) );
		add_filter( 'script_loader_tag', array( $this, 'async_turnstile' ), 10, 2 );

		// Comments – honeypot and URL removal work even without Turnstile keys.
		if ( $this->opt( 'remove_url_field' ) ) {
			add_filter( 'comment_form_default_fields', array( $this, 'remove_url_field' ) );
		}
		if ( $this->opt( 'enable_honeypot' ) ) {
			add_action( 'comment_form_top', array( $this, 'honeypot_field' ) );
			add_filter( 'preprocess_comment', array( $this, 'check_honeypot' ), 5 );
		}
		if ( $this->opt( 'protect_comments' ) && $this->turnstile_ready() ) {
			add_filter( 'comment_form_submit_field', array( $this, 'comment_widget' ) );
			add_filter( 'preprocess_comment', array( $this, 'check_comment' ), 10 );
		}

		if ( ! $this->turnstile_ready() ) {
			return;
		}

		// Login.
		if ( $this->opt( 'protect_login' ) ) {
			add_action( 'login_form', array( $this, 'echo_widget' ) );
			add_filter( 'authenticate', array( $this, 'check_login' ), 30, 1 );
		}

		// Registration (default WP).
		if ( $this->opt( 'protect_registration' ) ) {
			add_action( 'register_form', array( $this, 'echo_widget' ) );
			add_filter( 'registration_errors', array( $this, 'check_registration' ), 10, 1 );
		}

		// Lost password.
		if ( $this->opt( 'protect_lostpassword' ) ) {
			add_action( 'lostpassword_form', array( $this, 'echo_widget' ) );
			add_action( 'lostpassword_post', array( $this, 'check_lostpassword' ), 10, 1 );
		}

		// WooCommerce.
		if ( $this->opt( 'protect_woocommerce' ) && class_exists( 'WooCommerce' ) ) {
			add_action( 'woocommerce_login_form', array( $this, 'echo_widget' ) );
			add_action( 'woocommerce_register_form', array( $this, 'echo_widget' ) );
			add_filter( 'woocommerce_process_login_errors', array( $this, 'check_wc_login' ), 10, 1 );
			add_filter( 'woocommerce_registration_errors', array( $this, 'check_registration' ), 10, 1 );
		}
	}

	public function maybe_enqueue_front() {
		if ( ! $this->turnstile_ready() ) {
			return;
		}
		$need = false;
		if ( $this->opt( 'protect_comments' ) && is_singular() && comments_open() ) {
			$need = true;
		}
		if ( $this->opt( 'protect_woocommerce' ) && class_exists( 'WooCommerce' )
			&& function_exists( 'is_account_page' ) && ( is_account_page() || is_checkout() ) ) {
			$need = true;
		}
		if ( $need ) {
			$this->enqueue_script();
		}
	}

	public function maybe_enqueue_login() {
		if ( ! $this->turnstile_ready() ) {
			return;
		}
		if ( $this->opt( 'protect_login' ) || $this->opt( 'protect_registration' ) || $this->opt( 'protect_lostpassword' ) ) {
			$this->enqueue_script();
		}
	}

	public function async_turnstile( $tag, $handle ) {
		if ( 'cf-turnstile' === $handle && false === strpos( $tag, ' async' ) ) {
			$tag = str_replace( ' src=', ' async defer src=', $tag );
		}
		return $tag;
	}

	/* ---- Comments ---- */

	public function remove_url_field( $fields ) {
		unset( $fields['url'] );
		return $fields;
	}

	public function honeypot_field() {
		echo '<div aria-hidden="true" style="position:absolute!important;left:-9999px!important;top:-9999px!important;height:0;width:0;overflow:hidden;">'
			. '<label for="gdpr_csp_hp">' . esc_html__( 'Leave this field empty', 'gdpr-compatible-spam-protection' ) . '</label>'
			. '<input type="text" name="gdpr_csp_hp" id="gdpr_csp_hp" tabindex="-1" autocomplete="off" value="">'
			. '</div>';
	}

	public function check_honeypot( $commentdata ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Reading the honeypot field on the core comment form, which carries no plugin nonce; a non-empty value is itself the spam signal.
		if ( ! empty( $_POST['gdpr_csp_hp'] ) ) {
			wp_die(
				esc_html__( 'Your comment was flagged as automated spam.', 'gdpr-compatible-spam-protection' ),
				esc_html__( 'Spam detected', 'gdpr-compatible-spam-protection' ),
				array(
					'response'  => 403,
					'back_link' => true,
				)
			);
		}
		return $commentdata;
	}

	public function comment_widget( $submit_field ) {
		return $this->widget_html() . $submit_field;
	}

	public function check_comment( $commentdata ) {
		if ( $this->opt( 'skip_logged_in' ) && is_user_logged_in() ) {
			return $commentdata;
		}
		if ( ! $this->verify_token() ) {
			wp_die(
				wp_kses_post( $this->message() ),
				esc_html__( 'Spam detected', 'gdpr-compatible-spam-protection' ),
				array(
					'response'  => 403,
					'back_link' => true,
				)
			);
		}
		return $commentdata;
	}

	/* ---- Login / registration / lost password ---- */

	public function check_login( $user ) {
		if ( ! $this->is_protected_login_context() ) {
			return $user;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Detecting a wp-login.php credentials POST inside the core 'authenticate' filter; the login form intentionally has no nonce. Turnstile verification follows.
		if ( ! isset( $_POST['log'] ) ) { // Not a credentials form submit.
			return $user;
		}
		if ( ! $this->verify_token() ) {
			return new WP_Error( 'gdpr_csp_turnstile', $this->message() );
		}
		return $user;
	}

	public function check_registration( $errors ) {
		if ( ! $this->verify_token() ) {
			if ( is_wp_error( $errors ) ) {
				$errors->add( 'gdpr_csp_turnstile', $this->message() );
			} else {
				$errors = new WP_Error( 'gdpr_csp_turnstile', $this->message() );
			}
		}
		return $errors;
	}

	public function check_lostpassword( $errors ) {
		if ( is_wp_error( $errors ) && ! $this->verify_token() ) {
			$errors->add( 'gdpr_csp_turnstile', $this->message() );
		}
	}

	public function check_wc_login( $error ) {
		if ( ! $this->is_protected_login_context() ) {
			return $error;
		}
		if ( ! $this->verify_token() ) {
			if ( is_wp_error( $error ) ) {
				$error->add( 'gdpr_csp_turnstile', $this->message() );
				return $error;
			}
			return new WP_Error( 'gdpr_csp_turnstile', $this->message() );
		}
		return $error;
	}

	/* ===================================================================
	 * Uninstall
	 * =================================================================== */

	public static function uninstall() {
		delete_option( self::OPTION );
	}
}

register_uninstall_hook( GDPR_CSP_FILE, array( 'GDPR_Compatible_Spam_Protection', 'uninstall' ) );

add_action( 'plugins_loaded', array( 'GDPR_Compatible_Spam_Protection', 'instance' ) );
