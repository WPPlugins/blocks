<?php
/**
 * WooCommerce Subscriptions upgrade button.
 *
 * Adds an "Upgrade" action link on the customer's My Account → View
 * Subscription page, opening WCS Switcher to upgrade the plan.
 *
 * @package Blocks
 * @since   026.05.10
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds the Upgrade action to subscription views.
 *
 * @since 026.05.10
 */
final class Blocks_Woo_Upgrade_Button {

	const OPTION_NAME = 'blocks_woo_upgrade_button_enabled';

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
	 * Deferred attach: WC/WCS may not be loaded at bootstrap time.
	 *
	 * @since 026.05.10
	 * @return void
	 */
	public function on_plugins_loaded(): void {
		if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'WC_Subscriptions' ) ) {
			return;
		}
		add_action( 'init', array( $this, 'register_filter' ) );
	}

	/**
	 * Register the WCS view-actions filter on init for WP 6.7+ compatibility.
	 *
	 * @since 026.05.10
	 * @return void
	 */
	public function register_filter(): void {
		add_filter( 'wcs_view_subscription_actions', array( $this, 'add_upgrade_button' ), 10, 2 );
	}

	/**
	 * Append the Upgrade action to subscription action list.
	 *
	 * @since 026.05.10
	 *
	 * @param array<string, array<string, string>> $actions      Existing actions keyed by slug.
	 * @param object                               $subscription WC_Subscription instance.
	 * @return array<string, array<string, string>>
	 */
	public function add_upgrade_button( array $actions, $subscription ): array {
		if ( ! class_exists( 'WC_Subscriptions_Switcher' ) ) {
			return $actions;
		}
		if ( ! $subscription instanceof WC_Subscription ) {
			return $actions;
		}

		$items = $subscription->get_items();
		if ( empty( $items ) ) {
			return $actions;
		}

		$first_item = reset( $items );
		$item_id    = (int) key( $items );
		$item_data  = is_object( $first_item ) && method_exists( $first_item, 'get_data' ) ? (array) $first_item->get_data() : (array) $first_item;

		$switch_url = \WC_Subscriptions_Switcher::get_switch_url( $item_id, $item_data, $subscription );

		$actions['upgrade'] = array(
			'url'  => (string) $switch_url,
			'name' => __( 'Upgrade', 'blocks' ),
		);

		return $actions;
	}
}
