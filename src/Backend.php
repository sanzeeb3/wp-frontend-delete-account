<?php

namespace WPFrontendDeleteAccount;

use WPFrontendDeleteAccount\Emails\Emails;

/**
 * Handles the Settings page for WP Frontend Delete Account.
 *
 * @since  1.0.0
 *
 * @since  1.2.0 changed classname "WPFDA_Backend" to "Backend" with namespace.
 *
 * @class Backend
 */
class Backend {

	/**
	 * Initialize.
	 *
	 * @since  1.3.0 Change Constructor to init.
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'wpfda_register_setting_menu' ) );
		add_action( 'admin_init', array( $this, 'save_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'load_assets' ) );
		add_action( 'wp_ajax_wpfda_email_status', array( $this, 'email_status' ) );
		add_action( 'wp_ajax_wpfda_search_users', array( $this, 'search_users' ) );
		add_action( 'in_admin_header', array( $this, 'review_notice' ) );
		add_action( 'wp_ajax_wp_frontend_delete_account_dismiss_review_notice', array( $this, 'dismiss_review_notice' ) );
		add_action( 'admin_print_scripts', array( $this, 'remove_notices' ) );
	}

	/**
	 * Load assets for backend.
	 *
	 * @since  1.0.0
	 *
	 * @return void.
	 */
	public function load_assets() {

		global $current_screen;

		if ( 'settings_page_wp-frontend-delete-account' === $current_screen->id ) {

			$attribute_id = absint( get_option( 'wpfda_attribute' ) );
			$attribute_user = $attribute_id ? get_user_by( 'id', $attribute_id ) : false;
			$params = array(
				'pricing_page_url'    => wfda_fs()->get_upgrade_url(),
				'ajax_url'                     => admin_url( 'admin-ajax.php' ),
				'wpfda_general_settings_nonce' => wp_create_nonce( 'wp_frontend_delete_account_settings' ),
				'status_nonce'                 => wp_create_nonce( 'email-status' ),
				'review_nonce'                 => wp_create_nonce( 'review-notice' ),
				'enable_email'                 => esc_html__( 'Enable this email', 'wp-frontend-delete-account' ),
				'disable_email'                => esc_html__( 'Disable this email', 'wp-frontend-delete-account' ),
				'title'                        => get_option( 'wpfda_title', 'Delete Account' ),
				'button'                       => get_option( 'wpfda_button_label', 'Confirm' ),
				'attribute'                    => get_option( 'wpfda_attribute' ),
				'security'                     => get_option( 'wpfda_security', 'password' ),
				'password_text'                => get_option( 'wpfda_security_password_text', 'Enter password to confirm:' ),
				'captcha_question'             => get_option( 'wpfda_security_custom_captcha_question', 'Enter PERMANENTLY DELETE to confirm:' ),
				'captcha_answer'               => get_option( 'wpfda_security_custom_captcha_answer', 'PERMANENTLY DELETE' ),
				'before_content'               => get_option( 'wpfda_before_content', '' ),
				'require_acknowledgement'      => get_option( 'wpfda_require_acknowledgement', 'off' ),
				'acknowledgement_text'         => get_option( 'wpfda_acknowledgement_text', __( 'I understand that deleting my account is permanent.', 'wp-frontend-delete-account' ) ),
				'delete_comments'              => get_option( 'wpfda_delete_comments' ),
				'redirect_url'                 => get_option( 'wpfda_redirect_url' ),
				'users'                        => $attribute_user ? array( array( 'ID' => $attribute_user->ID, 'user_login' => $attribute_user->user_login ) ) : array(),
				'image_url'                    => plugins_url( 'assets/logo.png', WPFDA_PLUGIN_FILE ),
				'upgrade_notice_dismissed'             => get_option( 'wpfda_upgrade_notice_dismissed', 'no' ),
			);

			$suffix = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

			wp_enqueue_style( 'wpfda-backend', plugins_url( 'assets/css/backend.css', WPFDA_PLUGIN_FILE ), array(), WPFDA_VERSION, $media = 'all' );

			wp_enqueue_script( 'wpf-delete-account-settings-js', plugins_url( 'assets/js/admin/settings.min.js', WPFDA_PLUGIN_FILE ), array( 'wp-element', 'wp-i18n' ), WPFDA_VERSION, false );
			wp_localize_script(
				'wpf-delete-account-settings-js',
				'wpfda_plugins_params',
				$params
			);

			wp_enqueue_script( 'wpf-delete-account-js', plugins_url( 'assets/js/admin/backend' . $suffix . '.js', WPFDA_PLUGIN_FILE ), array( 'jquery' ), WPFDA_VERSION, false );
			wp_localize_script(
				'wpf-delete-account-js',
				'wpfda_plugins_params',
				$params
			);

		}//end if

	}

	/** Search a bounded set of users instead of loading the entire user table. */
	public function search_users() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		check_ajax_referer( 'wp_frontend_delete_account_settings', 'security' );
		$search = isset( $_GET['search'] ) ? sanitize_text_field( wp_unslash( $_GET['search'] ) ) : '';
		if ( strlen( $search ) < 2 ) {
			wp_send_json_success( array() );
		}
		$users = get_users( array(
			'search' => '*' . $search . '*',
			'search_columns' => array( 'user_login', 'user_email', 'display_name' ),
			'number' => 20,
			'fields' => array( 'ID', 'user_login' ),
		) );
		wp_send_json_success( $users );
	}

	/**
	 * Add WP Frontend Delete Account Submenu
	 *
	 * @since  1.0.0
	 *
	 * @return void.
	 */
	public function wpfda_register_setting_menu() {
		add_options_page( 'WP Frontend Delete Account Settings', 'WP Frontend Delete Account', 'manage_options', 'wp-frontend-delete-account', array( $this, 'wpfda_settings_page' ) );
	}

	/**
	 * Creates settings page.
	 *
	 * @since  1.0.0
	 *
	 * @return void.
	 */
	public function wpfda_settings_page() {

		$section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : '';
		echo '<h2 class="nav-tab-wrapper"><a href="' . esc_url( admin_url( 'options-general.php?page=wp-frontend-delete-account' ) ) . '" class="nav-tab ' . ( '' === $section ? 'nav-tab-active' : '' ) . '">' . esc_html__( 'General', 'wp-frontend-delete-account' ) . '</a>';
		do_action( 'wpfda_settings_tabs', $section );
		echo '<a href="' . esc_url( wp_nonce_url( admin_url( 'options-general.php?page=wp-frontend-delete-account&section=emails' ), 'wp-frontend-delete-account-emails' ) ) . '" class="nav-tab ' . ( 'emails' === $section ? 'nav-tab-active' : '' ) . '">' . esc_html__( 'Emails', 'wp-frontend-delete-account' ) . '</a></h2>';
		if ( 'advanced' === $section && has_action( 'wpfda_settings_section' ) ) {
			do_action( 'wpfda_settings_section', $section );
			return;
		}

		if ( isset( $_GET['section'] ) && 'emails' === $_GET['section'] ) {

			check_admin_referer( 'wp-frontend-delete-account-emails' );

			if ( ! isset( $_GET['email'] ) ) {
				Emails::overview();
			} else {
				// Manage Emails.
				if ( isset( $_GET['email'] ) ) {
					Emails::emails();
				}
			}

			return;
		}

		?>
		<h2><?php esc_html_e( 'General Settings', 'wp-frontend-delete-account' ); ?></h2>
		<div id="wp-frontend-delete-account-settings-page-container">
			<div id="wp-frontend-delete-account-settings-page">
			</div>

			<?php echo wp_kses_post( \wpfda_backend_sidebar() ); ?>
		</div>
		<?php
	}

	/**
	 * Save settings.
	 *
	 * @since  1.0.0
	 *
	 * @return void.
	 */
	public function save_settings() {//phpcs:ignore Generic.Metrics.CyclomaticComplexity.TooHigh

		if ( isset( $_POST['wp_frontend_delete_account_settings_nonce'] ) ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You are not allowed to change these settings.', 'wp-frontend-delete-account' ), '', array( 'response' => 403 ) );
			}

			// phpcs:ignore
			if ( ! wp_verify_nonce( $_POST['wp_frontend_delete_account_settings_nonce'], 'wp_frontend_delete_account_settings' )
				) {
				print 'Nonce Failed!';
				exit;
			}

			$options = array( 'wpfda_title', 'wpfda_button_label', 'wpfda_redirect_url', 'wpfda_attribute', 'wpfda_security', 'wpfda_security_password_text', 'wpfda_security_custom_captcha_question', 'wpfda_security_custom_captcha_answer', 'wpfda_load_assets_globally', 'wpfda_delete_comments', 'wpfda_email_receipent', 'wpfda_feedback_email_receipent', 'wpfda_enable_user_email', 'wpfda_enable_admin_email', 'wpfda_user_email_subject', 'wpfda_admin_email_subject', 'wpfda_enable_feedback_email', 'wpfda_feedback_email_subject', 'wpfda_enable_summary_email', 'wpfda_summary_email_receipent', 'wpfda_summary_email_subject', 'wpfda_summary_email_message', 'wpfda_require_acknowledgement', 'wpfda_acknowledgement_text' );

			foreach ( $options as $option ) {
				if ( isset( $_POST[ $option ] ) ) {
					$value = sanitize_text_field( wp_unslash( $_POST[ $option ] ) );
					update_option( $option, $value );
				}
			}
			if ( isset( $_POST['wpfda_before_content'] ) ) {
				update_option( 'wpfda_before_content', wp_kses_post( wp_unslash( $_POST['wpfda_before_content'] ) ) );
			}

			$email = isset( $_GET['email'] ) ? sanitize_text_field( wp_unslash( $_GET['email'] ) ) : '';

			if ( isset( $_POST [ 'wpfda_' . $email . '_email_message' ] ) ) {
				$editor = wp_kses(
					wp_unslash( $_POST[ 'wpfda_' . $email . '_email_message' ] ),
					array(
						'a'      => array(
							'href'  => array(),
							'title' => array(),
						),
						'b'      => array(),
						'br'     => array(),
						'h1'     => array(),
						'p'      => array(),
						'pre'    => array(),
						'ul'     => array(),
						'li'     => array(),
						'em'     => array(),
						'strong' => array(),
						'img'    => array(
							'src' => array(),
							'alt' => array(),
						),
					)
				);

				update_option( 'wpfda_' . $email . '_email_message', $editor );
			}//end if
		}//end if

	}

	/**
	 * Email status change from emails overview.
	 *
	 * @since  1.2.0
	 */
	public function email_status() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}

		check_admin_referer( 'email-status', 'security' );

		$email  = isset( $_POST['email'] ) ? sanitize_text_field( wp_unslash( $_POST['email'] ) ) : '';
		$enable = ! empty( $_POST['enable'] ) ? 'on' : 'off';

		update_option( 'wpfda_enable_' . $email . '_email', $enable );
	}

	/**
	 * Review notice.
	 *
	 * @since 1.5.8
	 */
	public function review_notice() {

		global $current_screen;
		if ( wfda_fs()->can_use_premium_code() ) {
			return;
		}

		// Show only to Admins.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$notice_dismissed = get_option( 'wpfda_upgrade_notice_dismissed', 'no' );

		if ( 'yes' === $notice_dismissed ) {
			return;
		}

		if ( ! empty( $current_screen->id ) && 'settings_page_wp-frontend-delete-account' !== $current_screen->id ) {
			return;
		}

		?>
			<div id="root">
			</div>
		<?php
	}

	/**
	 * Dismiss the reveiw notice on dissmiss click
	 *
	 * @since 1.5.8
	 */
	public function dismiss_review_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}

		check_admin_referer( 'review-notice', 'security' );

		if ( ! empty( $_POST['dismissed'] ) ) {
			update_option( 'wpfda_upgrade_notice_dismissed', 'yes' );
		}
	}

	/**
	 * Removes the admin notices on WP Frontend Delete Account settings page.
	 *
	 * @since 1.0.0
	 */
	public function remove_notices() { //phpcs:ignore Generic.Metrics.CyclomaticComplexity.TooHigh

		global $wp_filter;

		if ( ! isset( $_REQUEST['page'] ) || 'wp-frontend-delete-account' !== $_REQUEST['page'] ) { //phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		foreach ( array( 'user_admin_notices', 'admin_notices', 'all_admin_notices' ) as $wp_notice ) {
			if ( ! empty( $wp_filter[ $wp_notice ]->callbacks ) && is_array( $wp_filter[ $wp_notice ]->callbacks ) ) {
				foreach ( $wp_filter[ $wp_notice ]->callbacks as $priority => $hooks ) {
					foreach ( $hooks as $name => $arr ) {
						unset( $wp_filter[ $wp_notice ]->callbacks[ $priority ][ $name ] );
					}
				}
			}
		}
	}
}
