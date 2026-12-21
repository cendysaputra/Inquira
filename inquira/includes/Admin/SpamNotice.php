<?php
/**
 * Spam notice file.
 *
 * @package Inquira
 */

namespace Inquira\Admin;

use Inquira\Frontend\Modal;

defined( 'ABSPATH' ) || exit;

/**
 * Warns the shop owner when every submission becomes a WooCommerce order
 * but the form has no bot check, so spam would fill the order list.
 */
class SpamNotice {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_notices', array( $this, 'render' ) );
	}

	/**
	 * Whether the warning applies to the current settings.
	 *
	 * @return bool
	 */
	public static function needed() {
		return inquira_is_enabled( 'create_order' ) && ! Modal::is_turnstile_active();
	}

	/**
	 * Whether the current admin screen belongs to Inquira.
	 *
	 * @return bool
	 */
	public static function on_inquira_screen() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only screen check.
		$page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$tab  = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		return 'inquira-submissions' === $page || ( 'wc-settings' === $page && 'inquira' === $tab );
	}

	/**
	 * Render the notice.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! self::on_inquira_screen() || ! self::needed() ) {
			return;
		}

		printf(
			'<div class="notice notice-warning"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
			esc_html__( 'Inquira creates a WooCommerce order for every submission, but Cloudflare Turnstile is off, so spam submissions also become orders.', 'inquira' ),
			esc_url( admin_url( 'admin.php?page=wc-settings&tab=inquira&section=antispam' ) ),
			esc_html__( 'Turn on Turnstile', 'inquira' )
		);
	}
}
