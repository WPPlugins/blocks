<?php
/**
 * WooCommerce checkout messages.
 *
 * Renders custom messages around the checkout submit button:
 *   - Before: "Safe & Secure" terms-acceptance message.
 *   - After:  Priority support pitch.
 *
 * @package Blocks
 * @since   026.05.10
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Checkout messages around the submit button.
 *
 * @since 026.05.10
 */
final class Blocks_Woo_Checkout_Messages {

	const OPTION_BEFORE = 'blocks_woo_checkout_message_before_enabled';
	const OPTION_AFTER  = 'blocks_woo_checkout_message_after_enabled';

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
		$before_on = $this->settings->get_bool( self::OPTION_BEFORE );
		$after_on  = $this->settings->get_bool( self::OPTION_AFTER );

		if ( ! $before_on && ! $after_on ) {
			return;
		}

		add_action(
			'plugins_loaded',
			function () use ( $before_on, $after_on ): void {
				if ( ! class_exists( 'WooCommerce' ) ) {
					return;
				}
				if ( $before_on ) {
					add_action( 'woocommerce_review_order_before_submit', array( $this, 'output_before_button' ), 15 );
				}
				if ( $after_on ) {
					add_action( 'woocommerce_review_order_after_submit', array( $this, 'output_after_button' ), 15 );
				}
			},
			20
		);
	}

	/**
	 * @since 026.05.10
	 * @return void
	 */
	public function output_before_button(): void {
		$site_name = (string) get_bloginfo( 'name' );
		$terms_url = home_url( '/terms-and-conditions' );

		/**
		 * @since 026.05.10
		 * @param string $html Default HTML block.
		 */
		$html = sprintf(
			'<div class="checkingout-wrapper cm-before">
                <h4>Safe &amp; Secure <i class="fa fa-lock"></i></h4>
                <p>By checking out, you agree to the <a href="%1$s" target="_blank">%2$s Use Terms</a>.</p>
            </div>',
			esc_url( $terms_url ),
			esc_html( $site_name )
		);
		$html = apply_filters_deprecated( 'zen_checkout_before_button', array( $html ), '26.11.27.23', 'blocks_woo_checkout_before_button_html' );
		$html = is_scalar( $html ) ? (string) $html : '';
		$html = apply_filters( 'blocks_woo_checkout_before_button_html', $html );
		$html = is_scalar( $html ) ? (string) $html : '';

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static HTML, filter-overridable by site code.
		echo $html;
	}

	/**
	 * @since 026.05.10
	 * @return void
	 */
	public function output_after_button(): void {
		$site_name = (string) get_bloginfo( 'name' );
		$terms_url = home_url( '/terms-and-conditions#supportservice' );

		/**
		 * @since 026.05.10
		 * @param string $html Default HTML block.
		 */
		$html = sprintf(
			'<div class="checkingout-wrapper cm-after">
                <p class="checkingout-after">By checking out, you will get <a href="%1$s" target="_blank" title="%2$s">%3$s Priority Support</a> to make ensure <a href="%1$s" target="_blank" title="%4$s">%3$s</a> works for you.</p>
            </div>',
			esc_url( $terms_url ),
			esc_attr( $site_name ),
			esc_html( $site_name ),
			esc_attr( $site_name . ' - the best plugin' )
		);
		$html = apply_filters_deprecated( 'zen_checkout_after_button', array( $html ), '26.11.27.23', 'blocks_woo_checkout_after_button_html' );
		$html = is_scalar( $html ) ? (string) $html : '';
		$html = apply_filters( 'blocks_woo_checkout_after_button_html', $html );
		$html = is_scalar( $html ) ? (string) $html : '';

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static HTML, filter-overridable by site code.
		echo $html;
	}
}
