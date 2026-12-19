<?php
/**
 * WooCommerce auto-complete digital orders.
 *
 * When an online payment confirms an order containing only virtual or
 * downloadable products, transition the order status from "Processing"
 * directly to "Completed".
 *
 *
 * @package Blocks
 * @since   026.05.10
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Auto-completes virtual/downloadable orders after payment.
 *
 * @since 026.05.10
 */
final class Blocks_Woo_Auto_Complete {

	const OPTION_NAME = 'blocks_woo_auto_complete_enabled';

	/**
	 * Settings repository.
	 *
	 * @var Blocks_Settings_Repository
	 */
	private Blocks_Settings_Repository $settings;

	/**
	 * Constructor.
	 *
	 * @param Blocks_Settings_Repository $settings Repository.
	 */
	public function __construct( Blocks_Settings_Repository $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Register hooks.
	 *
	 * @since 026.05.10
	 * @return void
	 */
	public function register_hooks(): void {
		if ( ! $this->settings->get_bool( self::OPTION_NAME ) ) {
			return;
		}
		add_action( 'plugins_loaded', array( $this, 'on_plugins_loaded' ), 20 );
	}

	/**
	 * Deferred attach: WC may not be loaded at bootstrap time (alphabetical load order).
	 *
	 * @since 026.05.10
	 * @return void
	 */
	public function on_plugins_loaded(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_filter( 'woocommerce_payment_complete_order_status', array( $this, 'maybe_complete_order' ), 10, 3 );
	}

	/**
	 * Filter callback: switch the post-payment status to "completed" if the order is purely digital.
	 *
	 * @since 026.05.10
	 *
	 * @param string $status   Default order status after payment.
	 * @param int    $order_id Order ID.
	 * @param object $order    WC_Order instance.
	 * @return string
	 */
	public function maybe_complete_order( string $status, int $order_id, $order ): string {
		unset( $order_id );

		if ( ! is_object( $order ) ) {
			return $status;
		}

		/**
		 * Filter the auto-complete decision per order.
		 *
		 * @since 026.05.10
		 *
		 * @param bool   $auto_complete True to auto-complete (default), false to keep WC's status.
		 * @param object $order         WC_Order instance.
		 */
		$auto_complete = (bool) apply_filters( 'blocks_woo_auto_complete_orders', true, $order );
		if ( ! $auto_complete ) {
			return $status;
		}

		if ( $this->is_virtual_order( $order ) ) {
			return 'completed';
		}

		return $status;
	}

	/**
	 * True when every line item is virtual or downloadable.
	 *
	 * @since 026.05.10
	 *
	 * @param object $order WC_Order instance.
	 * @return bool
	 */
	private function is_virtual_order( $order ): bool {
		if ( ! method_exists( $order, 'get_items' ) ) {
			return false;
		}

		foreach ( $order->get_items() as $item ) {
			if ( ! is_object( $item ) || ! method_exists( $item, 'get_product' ) ) {
				continue;
			}
			$product = $item->get_product();
			if ( ! $product instanceof WC_Product ) {
				continue;
			}
			if ( ! $product->is_virtual() && ! $product->is_downloadable() ) {
				return false;
			}
		}

		return true;
	}
}
