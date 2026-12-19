<?php
/**
 * WooCommerce coupon category taxonomy.
 *
 * Registers the `shop-coupon-category` taxonomy on the `shop_coupon`
 * post type so admins can organize coupons hierarchically.
 *
 *
 * @package Blocks
 * @since   026.05.10
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the coupon category taxonomy.
 *
 * @since 026.05.10
 */
final class Blocks_Woo_Coupon_Category {

	const OPTION_NAME = 'blocks_woo_coupon_category_enabled';
	const TAXONOMY    = 'shop-coupon-category';
	const POST_TYPE   = 'shop_coupon';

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
		add_action( 'init', array( $this, 'register_taxonomy' ) );
	}

	/**
	 * Register the coupon category taxonomy.
	 *
	 * @since 026.05.10
	 * @return void
	 */
	public function register_taxonomy(): void {
		register_taxonomy(
			self::TAXONOMY,
			self::POST_TYPE,
			array(
				'label'              => __( 'Category', 'blocks' ),
				'public'             => false,
				'publicly_queryable' => false,
				'rewrite'            => false,
				'hierarchical'       => true,
				'show_ui'            => true,
				'show_admin_column'  => true,
				'query_var'          => false,
			)
		);
	}
}
