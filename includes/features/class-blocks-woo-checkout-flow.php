<?php
/**
 * WooCommerce checkout flow customizations.
 *
 * Four independently-toggleable behaviors:
 *   - Suppress the "added to cart" notice.
 *   - Auto-redirect from add-to-cart straight to checkout.
 *   - Enforce single-item cart (empties cart on each new add).
 *   - 3-second JS redirect from order-received to /my-account.
 *
 * @package Blocks
 * @since   026.05.10
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cart + checkout flow customization.
 *
 * @since 026.05.10
 */
final class Blocks_Woo_Checkout_Flow {

	const OPTION_REMOVE_ADDED   = 'blocks_woo_checkout_remove_added_message_enabled';
	const OPTION_REDIRECT_CHECK = 'blocks_woo_checkout_redirect_to_checkout_enabled';
	const OPTION_SINGLE_ITEM    = 'blocks_woo_checkout_single_item_cart_enabled';
	const OPTION_REDIRECT_ACCT  = 'blocks_woo_checkout_redirect_to_account_enabled';

	/** @var Blocks_Settings_Repository */
	private Blocks_Settings_Repository $settings;

	/** @param Blocks_Settings_Repository $settings Repository. */
	public function __construct( Blocks_Settings_Repository $settings ) {
		$this->settings = $settings;
	}

	/**
	 * @since 026.05.10
	 * @return void
	 */
	public function register_hooks(): void {
		$remove = $this->settings->get_bool( self::OPTION_REMOVE_ADDED );
		$rcheck = $this->settings->get_bool( self::OPTION_REDIRECT_CHECK );
		$single = $this->settings->get_bool( self::OPTION_SINGLE_ITEM );
		$racct  = $this->settings->get_bool( self::OPTION_REDIRECT_ACCT );

		if ( ! $remove && ! $rcheck && ! $single && ! $racct ) {
			return;
		}

		add_action(
			'plugins_loaded',
			function () use ( $remove, $rcheck, $single, $racct ): void {
				if ( ! class_exists( 'WooCommerce' ) ) {
					return;
				}
				if ( $remove ) {
					add_filter( 'wc_add_to_cart_message_html', '__return_false' );
				}
				if ( $rcheck ) {
					add_filter( 'woocommerce_add_to_cart_redirect', array( $this, 'redirect_to_checkout' ) );
				}
				if ( $single ) {
					add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'enforce_single_item_cart' ), 10, 3 );
				}
				if ( $racct ) {
					add_action( 'template_redirect', array( $this, 'redirect_after_checkout' ) );
				}
			},
			20
		);
	}

	/**
	 * @since 026.05.10
	 * @param string $url Default redirect URL.
	 * @return string
	 */
	public function redirect_to_checkout( string $url ): string {
		unset( $url );
		$raw          = get_option( 'woocommerce_checkout_page_id' );
		$checkout_id  = is_scalar( $raw ) ? (int) $raw : 0;
		$checkout_url = $checkout_id > 0 ? get_permalink( $checkout_id ) : '';
		return is_string( $checkout_url ) ? $checkout_url : '';
	}

	/**
	 * @since 026.05.10
	 * @param bool $valid      Whether add-to-cart is valid.
	 * @param int  $product_id Product being added.
	 * @param int  $quantity   Quantity being added.
	 * @return bool
	 */
	public function enforce_single_item_cart( bool $valid, int $product_id, int $quantity ): bool {
		unset( $product_id, $quantity );

		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return $valid;
		}

		if ( ! empty( WC()->cart->get_cart() ) && $valid ) {
			WC()->cart->empty_cart();
		}

		return $valid;
	}

	/**
	 * @since 026.05.10
	 * @return void
	 */
	public function redirect_after_checkout(): void {
		if ( ! function_exists( 'is_checkout' ) ) {
			return;
		}

		global $wp;

		if ( ! is_checkout() || empty( $wp->query_vars['order-received'] ) ) {
			return;
		}

		$redirect_url = apply_filters( 'blocks_woo_checkout_redirect_url', '/my-account/#awesome' );
		$redirect_url = is_scalar( $redirect_url ) ? (string) $redirect_url : '';

		add_action(
			'wp_footer',
			static function () use ( $redirect_url ): void {
				printf(
					'<script>setTimeout(function(){window.location.href="%s"},3000);</script>',
					esc_js( $redirect_url )
				);
			},
			999
		);
	}
}
