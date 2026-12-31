<?php
/**
 * Core Functions of the plugin for both frontend and backend.
 *
 * @since 1.0.0
 *
 * @since 1.2.0 Rename filename from functions-wp-frontend-delete-account.php to Functions.php
 *
 * @since 1.3.0 Move from includes/ dir to root dir.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Delete Account content.
 *
 * @return string
 */
function wpf_delete_account_content() {

	if ( ! wpfda_can_delete_account() ) {
		return;
	}

	wp_enqueue_style( 'wpfda-frontend-css' );
	wp_enqueue_script( 'wpfda-delete-account-frontend' );

	ob_start();

	?>
			<?php echo wp_kses_post( wpautop( get_option( 'wpfda_before_content', '' ) ) ); ?>
			<div class='wpfda-delete-account-container'></div>

			<script id='wpfda-delete-account-frontend-js'>
				var wpfda_plugins_params = <?php echo wp_json_encode( wpfda_i10n_data(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>
			</script>
	<?php

		return ob_get_clean();
}

/** Whether the current user is allowed to use self-service deletion. */
function wpfda_can_delete_account() {
	return is_user_logged_in() && apply_filters( 'wpfda_can_delete_account', true, wp_get_current_user() );
}

/** Backwards-compatible PRO helper. */
function wpfda_is_excluded() {
	return ! wpfda_can_delete_account();
}

/**
 * The i10n data to pass to JavaScript files.
 *
 * @since 1.5.7
 *
 * @return array An array of data
 */
function wpfda_i10n_data() {

	return array(
		'pricing_page_url'    => admin_url('options-general.php?page=wp-frontend-delete-account-pricing'),
		'ajax_url'            => admin_url( 'admin-ajax.php' ),
		'wpfda_nonce'         => wp_create_nonce( 'wpfda_nonce' ),
		'is_feedback_enabled' => get_option( 'wpfda_enable_feedback_email', 'no' ),
		'redirect_url'        => get_option( 'wpfda_redirect_url', '' ),
		'incorrect_answer'    => esc_html__( 'Incorrect Answer. Please try again.', 'wp-frontend-delete-account' ),
		'empty_password'      => esc_html__( 'Empty Password.', 'wp-frontend-delete-account' ),
		'processing'          => esc_html__( 'Processing...', 'wp-frontend-delete-account' ),
		'deleting'            => esc_html__( 'Deleting...', 'wp-frontend-delete-account' ),
		'wrong'               => esc_html__( 'Oops! Something went wrong', 'wp-frontend-delete-account' ),
		'button'              => get_option( 'wpfda_button_label', esc_html__( 'Confirm', 'wp-frontend-delete-account' ) ),
		'security'            => 'recaptcha_v2' === get_option( 'wpfda_security', 'password' ) ? 'password' : get_option( 'wpfda_security', 'password' ),
		'captcha_question'    => get_option( 'wpfda_security_custom_captcha_question', 'Enter PERMANENTLY DELETE to confirm:' ),
		'password_text'       => get_option( 'wpfda_security_password_text', esc_html__( 'Enter password to confirm:', 'wp-frontend-delete-account' ) ),
		'require_acknowledgement' => 'on' === get_option( 'wpfda_require_acknowledgement', 'off' ),
		'acknowledgement_text' => get_option( 'wpfda_acknowledgement_text', __( 'I understand that deleting my account is permanent.', 'wp-frontend-delete-account' ) ),
		'is_administrator'    => current_user_can( 'administrator' ),
	);
}

function wpfda_backend_sidebar() {

	ob_start();
	?>
	<div class="wp-frontend-delete-account-sidebar">
		<div class="wp-frontend-delete-account-widget wp-frontend-delete-account-box">
			<h2 class="wp-frontend-delete-account-widget_title"><?php esc_html_e( 'Account', 'wp-frontend-delete-account' ); ?></h2>
			<p><?php echo wfda_fs()->can_use_premium_code() ? esc_html__( 'You are using WP Frontend Delete Account PRO.', 'wp-frontend-delete-account' ) : esc_html__( 'You are using WP Frontend Delete Account Free.', 'wp-frontend-delete-account' ); ?></p>

			<p><a href="<?php echo esc_url( wfda_fs()->get_account_url() ); ?>"><strong><?php esc_html_e( 'Account',  'wp-frontend-delete-account' );?></strong></a> - <?php esc_html_e( 'your account information.', 'wp-frontend-delete-account' ); ?></p>
			<p><a href="https://miniplugins.com/how-to-allow-users-to-delete-their-account-from-frontend/" target="_blank"><strong><?php esc_html_e( 'Documentation',  'wp-frontend-delete-account' );?></strong></a> - <?php esc_html_e( 'docs & articles.', 'wp-frontend-delete-account' ); ?></p>
			<p><a href="<?php echo esc_url( admin_url( 'options-general.php?page=wp-frontend-delete-account-contact' ) ); ?>"><strong><?php esc_html_e( 'Support',  'wp-frontend-delete-account' );?></strong></a> - <?php esc_html_e( 'need help or have questions?', 'wp-frontend-delete-account' ); ?></p>
			<?php if ( ! wfda_fs()->can_use_premium_code() ) : ?><p><a href="<?php echo esc_url( wfda_fs()->get_upgrade_url() ); ?>"><strong><?php esc_html_e( 'Upgrade', 'wp-frontend-delete-account' ); ?></strong></a></p><?php endif; ?>

		</div><br/>

		<div class="wp-frontend-delete-account-widget wp-frontend-delete-account-box">
			<h2 class="wp-frontend-delete-account-widget_title"><?php esc_html_e( 'Our WordPress Plugins', 'wp-frontend-delete-account' ); ?></h2>
			<p><?php esc_html_e( 'Like this plugin? Check out our other WordPress plugins:', 'wp-frontend-delete-account' ); ?></p>
			<p><a href="https://miniplugins.com/birthday-for-woocommerce-premium/" target="_blank"><strong>Birthday For WooCommerce</strong></a> - <?php esc_html_e( 'WooCommerce Birthday plugin. Celebrate your customers birthday in style!', 'wp-frontend-delete-account' ); ?></p>
			<p><a href="https://miniplugins.com/customer-journey-for-woocommerce/" target="_blank"><strong>WooCommerce Customer Journey</strong></a> - <?php esc_html_e( 'A simple yet powerful plugin that records every step of the visitor until the order of the product.', 'wp-frontend-delete-account' ); ?></p>
		</div>
	</div>
	<?php

	return ob_get_clean();
}
