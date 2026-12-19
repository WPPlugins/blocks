<?php
/**
 * WooCommerce thank-you page customization.
 *
 * @package Blocks
 * @since   026.05.10
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

final class Blocks_Woo_Thank_You {

	const OPTION_NAME = 'blocks_woo_thank_you_enabled';

	private Blocks_Settings_Repository $settings;

	public function __construct( Blocks_Settings_Repository $settings ) {
		$this->settings = $settings;
	}

	public function register_hooks(): void {
		if ( ! $this->settings->get_bool( self::OPTION_NAME ) ) {
			return;
		}
		add_action( 'plugins_loaded', array( $this, 'on_plugins_loaded' ), 20 );
	}

	public function on_plugins_loaded(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_action( 'init', array( $this, 'register_action' ) );
	}

	public function register_action(): void {
		add_action( 'woocommerce_thankyou', array( $this, 'output_thank_you_message' ), 4 );
	}

	public function output_thank_you_message(): void {
		$site_name   = (string) get_bloginfo( 'name' );
		$site_slug   = sanitize_title( $site_name );
		$account_url = home_url( '/my-account' );
		$contact_url = home_url( '/contact' );

		$html = apply_filters(
			'blocks_woo_thank_you_html',
			$this->get_default_html( $site_name, $site_slug, $account_url, $contact_url ),
			$site_name
		);
		$html = is_scalar( $html ) ? (string) $html : '';

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Raw HTML block, filter-overridable by site code.
		echo $html;
	}

	private function get_default_html( string $site_name, string $site_slug, string $account_url, string $contact_url ): string {
		unset( $site_slug );

		return sprintf(
			'<div id="awesome" class="awesome"></div>
            <div id="awesome-wrpr" class="instructions iopen sr">
                <div class="instructions-inner inner">
                    <h1>You are Awesome, Thank you for your Order!</h1>
                    <p>Important to begin using the plugin, please read:</p>
                    <ol>
                        <li>Download the <a href="%1$s" target="_blank">%2$s.zip</a> - This is a full version.</li>
                        <li>Upload, Install and Activate <a href="%1$s" target="_blank">%2$s.zip</a></li>
                        <li>Activate your license with this <a href="%1$s" target="_blank">license key and product ID</a></li>
                        <li>Voila! you are ready to begin using %2$s.</li>
                    </ol>
                    <p>For <b>Support:</b> We have right here a cool <b>LIVE</b> Chat feature during office hours otherwise use our <a href="%3$s" target="_blank">Support form here</a>.</p>
                    <p>Thanks for being part of %2$s!</br><b class="theteam">The %2$s Team</b></p>
                    <a class="closer" href="#"></a>
                </div>
            </div>',
			esc_url( $account_url ),
			esc_html( $site_name ),
			esc_url( $contact_url )
		);
	}
}
