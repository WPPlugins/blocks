<?php
/**
 * WooCommerce checkout coupon toggle UI.
 *
 * Replaces WC's default coupon entry with an inline "Got a coupon?" link
 * that reveals a custom input synced to WC's hidden coupon field.
 *
 * @package Blocks
 * @since   026.05.10
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Inline coupon toggle for the classic checkout shortcode.
 *
 * @since 026.05.10
 */
final class Blocks_Woo_Checkout_Coupon {

	const OPTION_NAME   = 'blocks_woo_checkout_coupon_enabled';
	const SCRIPT_HANDLE = 'blocks-woo-checkout-coupon';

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
	 * Deferred attach: WC may not be loaded at bootstrap time.
	 *
	 * @since 026.05.10
	 * @return void
	 */
	public function on_plugins_loaded(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_action( 'init', array( $this, 'register_runtime_hooks' ) );
	}

	/**
	 * Attach runtime hooks on init for WP 6.7+ compatibility.
	 *
	 * @since 026.05.10
	 * @return void
	 */
	public function register_runtime_hooks(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_checkout_scripts' ) );
		add_action( 'woocommerce_checkout_order_review', array( $this, 'output_coupon_toggle' ), 15 );
	}

	/**
	 * Render the coupon toggle markup on checkout.
	 *
	 * @since 026.05.10
	 * @return void
	 */
	public function output_coupon_toggle(): void {
		?>
		<div class="blocks-coupon">
			<p>Got a coupon? Score! <a href="#" class="blocks-coupon-toggle showcoupons">Redeem it here.</a></p>
			<div class="blocks-coupon-form">
				<p>If you have a coupon code, please apply it below.</p>
				<input type="text" class="blocks-coupon-input input-text" placeholder="Coupon code" value="">
				<span class="button blocks-coupon-button">Apply coupon</span>
			</div>
		</div>
		<?php
	}

	/**
	 * Enqueue the inline JS handler (checkout pages only).
	 *
	 * @since 026.05.10
	 * @return void
	 */
	public function enqueue_checkout_scripts(): void {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
			return;
		}

		$version = defined( 'BLOCKS_VERSION' ) ? (string) BLOCKS_VERSION : '1.0';
		wp_register_script( self::SCRIPT_HANDLE, '', array(), $version, true );
		wp_enqueue_script( self::SCRIPT_HANDLE );
		wp_add_inline_script( self::SCRIPT_HANDLE, $this->get_inline_script() );
	}

	/**
	 * Build the checkout coupon-toggle script.
	 *
	 * @since 026.05.10
	 * @return string
	 */
	private function get_inline_script(): string {
		return <<<'JS'
(function() {
    'use strict';

    const init = () => {
        const toggle = document.querySelector('.blocks-coupon-toggle');
        const form = document.querySelector('.blocks-coupon-form');
        const input = document.querySelector('.blocks-coupon-input');
        const applyBtn = document.querySelector('.blocks-coupon-button');
        const wcCouponCode = document.getElementById('coupon_code');
        const wcApplyBtn = document.querySelector('.checkout_coupon .button');

        if (!toggle || !form) return;

        toggle.addEventListener('click', (e) => {
            e.preventDefault();
            form.classList.toggle('open');
            input?.focus();
        });

        input?.addEventListener('input', () => {
            if (wcCouponCode) {
                wcCouponCode.value = input.value;
            }
        });

        applyBtn?.addEventListener('click', () => {
            wcApplyBtn?.click();

            setTimeout(() => {
                form.classList.remove('open');
                if (input) input.value = '';
            }, 1000);
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
JS;
	}
}
