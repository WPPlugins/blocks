<?php
/**
 * WooCommerce Subscriptions renewal reminder email.
 *
 * Admin action that sends a personalized renewal reminder email with a
 * single-use, time-limited coupon. Customer clicks the CTA → cookie is
 * set → coupon auto-applies at checkout.
 *
 * @package Blocks
 * @since   026.05.10
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renewal reminder workflow.
 *
 * @since 026.05.10
 */
final class Blocks_Woo_Subscription_Email {

	const OPTION_NAME        = 'blocks_woo_subscription_email_enabled';
	const REST_NAMESPACE     = 'blocks/v1';
	const REST_ROUTE         = '/woo-subscription-email';
	const COUPON_AMOUNT      = 35;
	const COUPON_HOURS       = 48;
	const COOKIE_NAME        = 'blocks_woo_renew_coupon';
	const QUERY_PARAM        = 'blocks_renew_coupon';
	const LEGACY_COOKIE_NAME = 'zen_renew_coupon';
	const LEGACY_QUERY_PARAM = 'zen_coupon';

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
		if ( ! $this->settings->get_bool( self::OPTION_NAME ) ) {
			return;
		}
		add_action( 'plugins_loaded', array( $this, 'on_plugins_loaded' ), 20 );
	}

	/**
	 * @since 026.05.10
	 * @return void
	 */
	public function on_plugins_loaded(): void {
		if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'WC_Subscriptions' ) ) {
			return;
		}
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		add_filter( 'woocommerce_subscription_list_table_actions', array( $this, 'add_email_action' ), 10, 2 );
		add_action( 'admin_footer', array( $this, 'render_script' ) );
		add_action( 'template_redirect', array( $this, 'capture_coupon_param' ) );
		add_action( 'woocommerce_before_checkout_form', array( $this, 'auto_apply_coupon' ) );
	}

	/**
	 * @since 026.05.10
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			self::REST_ROUTE,
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'send_renewal_email' ),
				'permission_callback' => static function (): bool {
					// phpcs:ignore WordPress.WP.Capabilities.Unknown -- manage_woocommerce is a documented WC capability.
					return current_user_can( 'manage_woocommerce' );
				},
				'args'                => array(
					'subscription_id' => array(
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * @since 026.05.10
	 * @param array<string, string> $actions      Existing actions.
	 * @param object                $subscription Subscription instance.
	 * @return array<string, string>
	 */
	public function add_email_action( array $actions, $subscription ): array {
		if ( ! is_object( $subscription ) || ! method_exists( $subscription, 'get_user' ) ) {
			return $actions;
		}

		$user  = $subscription->get_user();
		$email = $user && isset( $user->user_email ) ? (string) $user->user_email : '';
		$id    = method_exists( $subscription, 'get_id' ) ? (int) $subscription->get_id() : 0;

		$actions['email'] = sprintf(
			'<a href="#" class="blocks-send-renewal-email" data-tip="%1$d|%2$s">Email</a>',
			$id,
			esc_attr( $email )
		);

		return $actions;
	}

	/**
	 * @since 026.05.10
	 * @param WP_REST_Request $request REST request.
	 * @return WP_REST_Response
	 */
	public function send_renewal_email( WP_REST_Request $request ): WP_REST_Response {
		$sub_param       = $request->get_param( 'subscription_id' );
		$subscription_id = is_scalar( $sub_param ) ? (int) $sub_param : 0;
		$subscription    = function_exists( 'wcs_get_subscription' ) ? wcs_get_subscription( $subscription_id ) : null;

		if ( ! $subscription instanceof WC_Subscription ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Subscription not found.',
				),
				404
			);
		}

		$user = $subscription->get_user();
		if ( ! $user ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => 'No customer found for this subscription.',
				),
				400
			);
		}

		$email      = (string) $user->user_email;
		$first_name = '' !== (string) $user->first_name ? (string) $user->first_name : (string) $user->display_name;

		$next_payment = $subscription->get_date( 'next_payment' );
		$next_ts      = $next_payment ? strtotime( (string) $next_payment ) : false;
		$next_date    = is_int( $next_ts ) ? wp_date( 'F j, Y', $next_ts ) : 'soon';

		$default_product_name = apply_filters( 'blocks_woo_subscription_email_default_product_name', 'Plugin' );
		$default_product_name = is_scalar( $default_product_name ) ? (string) $default_product_name : '';
		$product_name         = $default_product_name;
		$first_item           = null;
		$items                = $subscription->get_items();
		if ( ! empty( $items ) ) {
			$first_item   = reset( $items );
			$product_name = is_object( $first_item ) && method_exists( $first_item, 'get_name' )
				? (string) $first_item->get_name()
				: $default_product_name;
		}

		$coupon_code = $this->create_coupon( $email, $subscription_id );
		if ( null === $coupon_code ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Failed to create coupon.',
				),
				500
			);
		}

		$myaccount_url = (string) get_permalink( wc_get_page_id( 'myaccount' ) );
		$renew_url     = add_query_arg(
			array(
				'subscription_renewal_early' => $subscription_id,
				'subscription_renewal'       => 'true',
				self::QUERY_PARAM            => $coupon_code,
				'nocache'                    => wp_rand( 100000, 999999 ),
			),
			$myaccount_url
		);

		$regular_price = 0.0;
		if ( is_object( $first_item ) && method_exists( $first_item, 'get_product' ) ) {
			$product = $first_item->get_product();
			if ( is_object( $product ) && method_exists( $product, 'get_regular_price' ) ) {
				$regular_price = (float) $product->get_regular_price();
			}
		}
		$savings       = number_format( $regular_price * ( self::COUPON_AMOUNT / 100 ), 2 );
		$registered_ts = $user->user_registered ? strtotime( (string) $user->user_registered ) : false;
		$member_since  = is_int( $registered_ts ) ? wp_date( 'Y', $registered_ts ) : '';

		$site_count = '';
		if ( preg_match( '/(\d+)\s*Sites?/i', $product_name, $m ) ) {
			$site_count = $m[1];
		} elseif ( false !== stripos( $product_name, 'Single' ) ) {
			$site_count = '1';
		}

		$body  = '<p>Hi ' . esc_html( $first_name ) . ',</p>';
		$body .= '<p>Your <strong>' . esc_html( $product_name ) . '</strong> subscription renews on <strong>' . esc_html( (string) $next_date ) . '</strong>.</p>';
		$body .= '<p>Just a heads-up — if your payment method is outdated, your renewal may fail';
		if ( '' !== $site_count ) {
			$body .= ' and your <strong>' . esc_html( $site_count ) . ' site' . ( '1' !== $site_count ? 's' : '' ) . ' will lose access</strong> to updates, support, and security patches';
		}
		$body .= '.</p>';
		$body .= '<p>It takes 30 seconds to confirm your payment details.';
		if ( '' !== $member_since ) {
			$body .= ' And because you\'ve been with us since ' . esc_html( (string) $member_since ) . ',';
		} else {
			$body .= ' As a thank you for being a loyal customer,';
		}
		$body .= ' here\'s an exclusive <strong>' . esc_html( (string) self::COUPON_AMOUNT ) . '% off your next renewal</strong>:</p>';
		$body .= '<p style="text-align:center;padding:15px;background:#f0f0f0;border-radius:5px;font-size:18px;font-weight:bold;letter-spacing:2px;">' . esc_html( $coupon_code ) . '</p>';
		if ( (float) $savings > 0 ) {
			$body .= '<p style="text-align:center;color:#28a745;font-weight:600;">You save $' . esc_html( $savings ) . '</p>';
		}
		$body     .= '<p style="text-align:center;color:#999;font-size:13px;">This code expires in ' . esc_html( (string) self::COUPON_HOURS ) . ' hours.</p>';
		$cta_label = '1' === $site_count ? 'Keep My Site Supported' : 'Keep My Sites Supported';
		$cta_label = apply_filters( 'blocks_woo_subscription_email_cta_label', $cta_label, $site_count );
		$cta_label = is_scalar( $cta_label ) ? (string) $cta_label : '';
		$body     .= '<p style="text-align:center;"><a href="' . esc_url( $renew_url ) . '" style="display:inline-block;padding:12px 30px;background:#7f54b3;color:#ffffff;text-decoration:none;border-radius:4px;font-weight:bold;">' . esc_html( $cta_label ) . '</a></p>';
		$body     .= '<p>If you have any questions, just reply to this email.</p>';

		$signoff = apply_filters( 'blocks_woo_subscription_email_signoff', 'Thanks for being part of our community.' );
		$signoff = is_scalar( $signoff ) ? (string) $signoff : '';
		$body   .= '<p>' . esc_html( $signoff ) . '</p>';

		$heading       = apply_filters( 'blocks_woo_subscription_email_heading', 'Your renewal is coming up' );
		$heading       = is_scalar( $heading ) ? (string) $heading : '';
		$site_name     = (string) get_bloginfo( 'name' );
		$subject_token = "\xF0\x9F\x8E\x81 Your " . $site_name . ' ' . self::COUPON_AMOUNT . '% renewal discount is ready';
		$subject       = apply_filters( 'blocks_woo_subscription_email_subject', $subject_token, self::COUPON_AMOUNT, $site_name );
		$subject       = is_scalar( $subject ) ? (string) $subject : '';

		$mailer  = WC()->mailer();
		$wrapped = $mailer->wrap_message( $heading, $body );

		$bcc_raw      = get_option( 'blocks_woo_subscription_email_bcc_addresses', '' );
		$bcc_option   = is_string( $bcc_raw ) ? $bcc_raw : '';
		$bcc_defaults = array();
		if ( '' !== $bcc_option ) {
			foreach ( array_map( 'trim', explode( ',', $bcc_option ) ) as $entry ) {
				if ( '' !== $entry ) {
					$bcc_defaults[] = $entry;
				}
			}
		}

		$bcc_addresses = (array) apply_filters( 'blocks_woo_subscription_email_bcc_addresses', $bcc_defaults );

		$headers = '';
		foreach ( $bcc_addresses as $addr ) {
			if ( is_string( $addr ) && '' !== $addr ) {
				$headers .= 'Bcc: ' . sanitize_email( $addr ) . "\r\n";
			}
		}

		try {
			$sent = $mailer->send( $email, $subject, $wrapped, $headers );
		} catch ( \Exception $e ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Email send failed: ' . $e->getMessage(),
				),
				500
			);
		}

		if ( ! $sent ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Email failed to send.',
				),
				500
			);
		}

		$subscription->add_order_note(
			sprintf(
				'Renewal reminder email sent to %1$s with coupon %2$s (%3$d%% off). — Blocks',
				$email,
				$coupon_code,
				self::COUPON_AMOUNT
			),
			0,
			true
		);

		$subscription->update_meta_data( '_blocks_last_email_sent_at', (string) time() );
		$subscription->update_meta_data( '_blocks_last_email_coupon', $coupon_code );
		$subscription->save();

		return new WP_REST_Response(
			array(
				'success' => true,
				'message' => sprintf( 'Email sent to %1$s with coupon %2$s.', $email, $coupon_code ),
			),
			200
		);
	}

	/**
	 * @since 026.05.10
	 * @param string $email           Customer email.
	 * @param int    $subscription_id Subscription ID.
	 * @return string|null Coupon code or null on failure.
	 */
	private function create_coupon( string $email, int $subscription_id ): ?string {
		$code = 'RENEW-' . $subscription_id . '-' . strtoupper( wp_generate_password( 4, false ) );

		try {
			$coupon = new WC_Coupon();
			$coupon->set_code( $code );
			$coupon->set_discount_type( 'percent' );
			$coupon->set_amount( (string) self::COUPON_AMOUNT );
			$coupon->set_usage_limit( 1 );
			$coupon->set_individual_use( true );
			$coupon->set_email_restrictions( array( $email ) );
			$coupon->set_date_expires( time() + ( self::COUPON_HOURS * 3600 ) );
			$coupon->set_description( 'Auto-generated renewal reminder for subscription #' . $subscription_id );
			$coupon->save();
			return $code;
		} catch ( \Exception $e ) {
			return null;
		}
	}

	/**
	 * @since 026.05.10
	 * @return void
	 */
	public function capture_coupon_param(): void {
		$coupon_code = $this->read_coupon_query_param();
		if ( '' === $coupon_code ) {
			return;
		}
		setcookie( self::COOKIE_NAME, $coupon_code, time() + ( self::COUPON_HOURS * 3600 ), '/', '', is_ssl(), true );
	}

	/**
	 * @since 026.05.10
	 * @return void
	 */
	public function auto_apply_coupon(): void {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}

		$coupon_code = $this->read_coupon_cookie();
		if ( '' === $coupon_code ) {
			return;
		}

		$coupon = new WC_Coupon( $coupon_code );
		if ( $coupon->get_id() <= 0 ) {
			$this->clear_coupon_cookies();
			return;
		}

		$expiry = $coupon->get_date_expires();
		if ( $expiry && time() > $expiry->getTimestamp() ) {
			$this->clear_coupon_cookies();
			return;
		}

		foreach ( WC()->cart->get_applied_coupons() as $existing ) {
			if ( $existing !== $coupon_code ) {
				WC()->cart->remove_coupon( $existing );
			}
		}

		if ( ! WC()->cart->has_discount( $coupon_code ) ) {
			WC()->cart->apply_coupon( $coupon_code );
		}

		$this->clear_coupon_cookies();
	}

	/** @return string */
	private function read_coupon_query_param(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only capture from an email link.
		if ( array_key_exists( self::QUERY_PARAM, $_GET ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only capture from an email link.
			return is_string( $_GET[ self::QUERY_PARAM ] ) ? sanitize_text_field( wp_unslash( $_GET[ self::QUERY_PARAM ] ) ) : '';
		}
		if ( $this->legacy_subscription_email_owner_is_active() ) {
			return '';
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only compatibility capture from an email link.
		return isset( $_GET[ self::LEGACY_QUERY_PARAM ] ) && is_string( $_GET[ self::LEGACY_QUERY_PARAM ] )
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only compatibility capture from an email link.
			? sanitize_text_field( wp_unslash( $_GET[ self::LEGACY_QUERY_PARAM ] ) )
			: '';
	}

	/** @return string */
	private function read_coupon_cookie(): string {
		if ( array_key_exists( self::COOKIE_NAME, $_COOKIE ) ) {
			return is_string( $_COOKIE[ self::COOKIE_NAME ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE_NAME ] ) ) : '';
		}
		if ( $this->legacy_subscription_email_owner_is_active() ) {
			return '';
		}
		return isset( $_COOKIE[ self::LEGACY_COOKIE_NAME ] ) && is_string( $_COOKIE[ self::LEGACY_COOKIE_NAME ] )
			? sanitize_text_field( wp_unslash( $_COOKIE[ self::LEGACY_COOKIE_NAME ] ) )
			: '';
	}


	private function legacy_subscription_email_owner_is_active(): bool {
		return class_exists( 'Zen\\WooSubscriptionEmail', false )
			|| (bool) apply_filters( 'blocks_woo_legacy_subscription_email_owner_active', false );
	}

	/**
	 * @since 026.05.10
	 * @return void
	 */
	private function clear_coupon_cookies(): void {
		setcookie( self::COOKIE_NAME, '', time() - 3600, '/', '', is_ssl(), true );
		setcookie( self::LEGACY_COOKIE_NAME, '', time() - 3600, '/', '', is_ssl(), true );
	}

	/**
	 * @since 026.05.10
	 * @return void
	 */
	public function render_script(): void {
		$screen = get_current_screen();
		if ( ! $screen || 'woocommerce_page_wc-orders--shop_subscription' !== $screen->id ) {
			return;
		}

		$rest_url = esc_url( rest_url( self::REST_NAMESPACE . self::REST_ROUTE ) );
		$nonce    = wp_create_nonce( 'wp_rest' );
		?>
		<script>
		(function() {
			var restUrl = '<?php echo esc_js( $rest_url ); ?>';
			var nonce = '<?php echo esc_js( $nonce ); ?>';

			document.querySelectorAll('.blocks-send-renewal-email').forEach(function(link) {
				link.addEventListener('click', function(e) {
					e.preventDefault();

					var dataTip = this.getAttribute('data-tip');
					if (!dataTip) return;
					var parts = dataTip.split('|');
					var subId = parts[0];
					var email = parts[1] || '';

					if (!confirm('Send renewal reminder with <?php echo (int) self::COUPON_AMOUNT; ?>% coupon to ' + email + '?')) {
						return;
					}

					var el = this;
					el.textContent = 'Sending...';
					el.style.pointerEvents = 'none';

					fetch(restUrl, {
						method: 'POST',
						headers: {
							'Content-Type': 'application/json',
							'X-WP-Nonce': nonce
						},
						body: JSON.stringify({ subscription_id: parseInt(subId, 10) })
					})
					.then(function(r) { return r.json(); })
					.then(function(data) {
						if (data.success) {
							el.textContent = 'Sent';
							el.style.color = '#28a745';
						} else {
							alert('Error: ' + (data.message || 'Unknown error'));
							el.textContent = 'Email';
							el.style.pointerEvents = '';
						}
					})
					.catch(function(err) {
						alert('Request failed: ' + err.message);
						el.textContent = 'Email';
						el.style.pointerEvents = '';
					});
				});
			});
		})();
		</script>
		<?php
	}
}
