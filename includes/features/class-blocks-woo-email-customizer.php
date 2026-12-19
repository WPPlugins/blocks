<?php
/**
 * WooCommerce email customizer.
 *
 * Four independently-toggleable filters:
 *   - BCC headers on every WC email (addresses from a filter).
 *   - Custom subjects for completed / renewal / cancelled orders.
 *
 *
 * @package Blocks
 * @since   026.05.10
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Email headers + subject filters.
 *
 * @since 026.05.10
 */
final class Blocks_Woo_Email_Customizer {

	const OPTION_BCC       = 'blocks_woo_email_bcc_enabled';
	const OPTION_COMPLETED = 'blocks_woo_email_subject_completed_enabled';
	const OPTION_RENEWAL   = 'blocks_woo_email_subject_renewal_enabled';
	const OPTION_CANCELLED = 'blocks_woo_email_subject_cancelled_enabled';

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
		$bcc       = $this->settings->get_bool( self::OPTION_BCC );
		$completed = $this->settings->get_bool( self::OPTION_COMPLETED );
		$renewal   = $this->settings->get_bool( self::OPTION_RENEWAL );
		$cancelled = $this->settings->get_bool( self::OPTION_CANCELLED );

		if ( ! $bcc && ! $completed && ! $renewal && ! $cancelled ) {
			return;
		}

		add_action(
			'plugins_loaded',
			function () use ( $bcc, $completed, $renewal, $cancelled ): void {
				if ( ! class_exists( 'WooCommerce' ) ) {
					return;
				}
				if ( $bcc ) {
					add_filter( 'woocommerce_email_headers', array( $this, 'add_bcc_headers' ), 10, 2 );
				}
				if ( $completed ) {
					add_filter( 'woocommerce_email_subject_customer_completed_order', array( $this, 'completed_order_subject' ), 1, 2 );
				}
				if ( $renewal ) {
					add_filter( 'woocommerce_email_subject_customer_completed_renewal_order', array( $this, 'completed_renewal_subject' ), 1, 2 );
				}
				if ( $cancelled ) {
					add_filter( 'woocommerce_email_subject_cancelled_order', array( $this, 'cancelled_order_subject' ), 10, 2 );
				}
			},
			20
		);
	}

	/**
	 * @since 026.05.10
	 * @param string $headers  Existing header string.
	 * @param string $email_id Email type identifier.
	 * @return string
	 */
	public function add_bcc_headers( string $headers, string $email_id ): string {
		unset( $email_id );


		$raw          = get_option( 'blocks_woo_email_bcc_addresses', '' );
		$option_value = is_string( $raw ) ? $raw : '';
		$defaults     = array();
		if ( '' !== $option_value ) {
			foreach ( array_map( 'trim', explode( ',', $option_value ) ) as $entry ) {
				if ( '' !== $entry ) {
					$defaults[] = $entry;
				}
			}
		}
		if ( array() === $defaults && ! $this->legacy_bcc_owner_is_active() ) {
			$defaults = (array) apply_filters_deprecated( 'zen_email_bcc_addresses', array( array() ), '26.11.27.23', 'blocks_woo_email_bcc_addresses' );
		}


		$addresses = (array) apply_filters( 'blocks_woo_email_bcc_addresses', $defaults );

		foreach ( $addresses as $email ) {
			if ( is_string( $email ) ) {
				$email = sanitize_email( $email );
				if ( '' !== $email ) {
					$headers .= 'BCC: ' . $email . "\r\n";
				}
			}
		}

		return $headers;
	}


	private function legacy_bcc_owner_is_active(): bool {
		return class_exists( 'Zen\\WooEmailCustomizer', false )
			|| (bool) apply_filters( 'blocks_woo_legacy_bcc_owner_active', false );
	}

	/**
	 * @since 026.05.10
	 * @param string $subject Default subject.
	 * @param object $order   WC_Order instance.
	 * @return string
	 */
	public function completed_order_subject( string $subject, $order ): string {
		unset( $subject );
		if ( ! $order instanceof WC_Order ) {
			return '';
		}
		return sprintf(
			'Hi %1$s, your $%2$s order %3$s is complete',
			$order->get_billing_first_name(),
			$order->get_total(),
			$this->get_order_reference( $order )
		);
	}

	/**
	 * @since 026.05.10
	 * @param string $subject Default subject.
	 * @param object $order   WC_Order instance.
	 * @return string
	 */
	public function completed_renewal_subject( string $subject, $order ): string {
		unset( $subject );
		if ( ! $order instanceof WC_Order ) {
			return '';
		}
		return sprintf(
			'Hi %1$s, your $%2$s subscription renewal %3$s is complete',
			$order->get_billing_first_name(),
			$order->get_total(),
			$this->get_order_reference( $order )
		);
	}

	/**
	 * @since 026.05.10
	 * @param string $subject Default subject.
	 * @param object $order   WC_Order instance.
	 * @return string
	 */
	public function cancelled_order_subject( string $subject, $order ): string {
		unset( $subject );
		if ( ! $order instanceof WC_Order ) {
			return '';
		}
		return sprintf(
			'Hi %1$s, your $%2$s subscription renewal %3$s has been cancelled',
			$order->get_billing_first_name(),
			$order->get_total(),
			$this->get_order_reference( $order )
		);
	}

	/**
	 * @since 026.05.10
	 * @param WC_Order $order WC_Order instance.
	 * @return string
	 */
	private function get_order_reference( WC_Order $order ): string {
		$method = ucfirst( (string) $order->get_payment_method() );
		$number = (string) $order->get_order_number();
		$prefix = '' !== $method ? $method[0] : '';
		return $prefix . $number;
	}
}
