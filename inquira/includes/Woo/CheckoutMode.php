<?php
/**
 * Checkout mode.
 *
 * @package Inquira
 */

namespace Inquira\Woo;

defined( 'ABSPATH' ) || exit;

/**
 * Checkout mode.
 */
class CheckoutMode {

	/**
	 * Is replace.
	 *
	 * @return bool
	 */
	public static function is_replace() {
		return 'replace' === inquira_get_setting( 'checkout_mode' ) && ! empty( inquira_get_enabled_channels() );
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'init', array( $this, 'remove_checkout_buttons' ), 20 );
		add_filter( 'body_class', array( $this, 'add_body_class' ) );
		add_action( 'template_redirect', array( $this, 'redirect_checkout' ) );
		add_action( 'woocommerce_checkout_process', array( $this, 'block_classic_checkout' ) );
		add_filter( 'rest_pre_dispatch', array( $this, 'block_store_api_checkout' ), 10, 3 );
	}

	/**
	 * Refuse classic checkout submissions in replace mode.
	 *
	 * Hiding the checkout page is not enough: the checkout form can still be
	 * posted to the wc-ajax=checkout endpoint directly.
	 *
	 * @return void
	 * @throws \Exception When replace mode is active.
	 */
	public function block_classic_checkout() {
		if ( self::is_replace() ) {
			throw new \Exception( esc_html__( 'Online checkout is not available. Please use the order button.', 'inquira' ) );
		}
	}

	/**
	 * Refuse Store API checkout requests in replace mode.
	 *
	 * @param mixed             $result  Response to replace the requested version with.
	 * @param \WP_REST_Server   $server  Server.
	 * @param \WP_REST_Request  $request Request.
	 * @return mixed
	 */
	public function block_store_api_checkout( $result, $server, $request ) {
		if ( null !== $result || ! is_object( $request ) || ! method_exists( $request, 'get_route' ) || ! self::is_replace() ) {
			return $result;
		}

		if ( 'GET' !== strtoupper( (string) $request->get_method() ) && preg_match( '#^/wc/store(/v\d+)?/checkout/?$#', (string) $request->get_route() ) ) {
			return new \WP_Error( 'inquira_checkout_disabled', __( 'Online checkout is not available. Please use the order button.', 'inquira' ), array( 'status' => 403 ) );
		}

		return $result;
	}

	/**
	 * Remove checkout buttons.
	 *
	 * @return void
	 */
	public function remove_checkout_buttons() {
		if ( ! self::is_replace() ) {
			return;
		}

		remove_action( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', 20 );
		remove_action( 'woocommerce_proceed_to_checkout', 'wc_get_pay_buttons', 10 );
		remove_action( 'woocommerce_widget_shopping_cart_buttons', 'woocommerce_widget_shopping_cart_proceed_to_checkout', 20 );
	}

	/**
	 * Add body class.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public function add_body_class( $classes ) {
		if ( self::is_replace() ) {
			$classes[] = 'inquira-replace-checkout';
		}

		return $classes;
	}

	/**
	 * Redirect checkout.
	 *
	 * @return void
	 */
	public function redirect_checkout() {
		if ( ! self::is_replace() || ! is_checkout() || is_wc_endpoint_url() ) {
			return;
		}

		wp_safe_redirect( wc_get_cart_url() );
		exit;
	}
}
