<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Analytics;

use RenzoJohnson\Blocks\Security\SecretStore;

\defined( 'ABSPATH' ) || exit;

final class MeasurementProtocolClient {
	private \Blocks_Settings_Repository $settings;
	private SecretStore $secret_store;
	public const HOOK         = 'blocks_ga4_mp_deliver';
	public const GROUP        = 'blocks';
	public const MAX_ATTEMPTS = 3;

	private const ENDPOINT           = 'https://www.google-analytics.com/mp/collect';
	private const OPTION_ENABLED     = 'blocks_ga4_ecommerce_enabled';
	private const OPTION_EVENT       = 'blocks_ga4_add_to_cart_enabled';
	private const OPTION_MEASUREMENT = 'blocks_ga4_measurement_id';
	private const OPTION_SECRET      = 'blocks_ga4_mp_api_secret';

	public function __construct( \Blocks_Settings_Repository $settings, SecretStore $secret_store ) {
		$this->settings     = $settings;
		$this->secret_store = $secret_store;
	}

	public function register_hooks(): void {
		\add_action( self::HOOK, \Closure::fromCallable( array( $this, 'deliver' ) ), 10, 5 );
	}

	/**
	 * @param array<string, mixed> $params Event parameters.
	 */
	public function queue( string $event_name, array $params ): bool {
		if (
			! $this->settings->get_bool( self::OPTION_ENABLED )
			|| ! $this->settings->get_bool( self::OPTION_EVENT )
			|| '' === $this->measurement_id()
			|| '' === $this->api_secret()
			|| 1 !== \preg_match( '/^[a-z][a-z0-9_]{0,39}$/', $event_name )
			|| ! (bool) \apply_filters( 'blocks_ga4_should_send', true, $event_name )
		) {
			return false;
		}

		$filtered_params = \apply_filters( 'blocks_ga4_event_params', $params, $event_name );
		if ( ! \is_array( $filtered_params ) ) {
			return false;
		}

		return $this->schedule( array( $event_name, $filtered_params, $this->client_id(), $this->session_id(), 0 ), 0 );
	}

	/**
	 * @param array<string, mixed> $params Event parameters.
	 */
	public function deliver( string $event_name, array $params, string $client_id, string $session_id, int $attempt ): void {
		$measurement_id = $this->measurement_id();
		$api_secret     = $this->api_secret();
		if ( '' === $measurement_id || '' === $api_secret || 1 !== \preg_match( '/^[a-z][a-z0-9_]{0,39}$/', $event_name ) ) {
			return;
		}

		if ( '' !== $session_id ) {
			$params['session_id'] = $session_id;
		}
		$params['engagement_time_msec'] = 1;

		$body = \wp_json_encode(
			array(
				'client_id' => $client_id,
				'events'    => array(
					array(
						'name'   => $event_name,
						'params' => $params,
					),
				),
			)
		);
		if ( ! \is_string( $body ) ) {
			$this->retry_or_fail( $event_name, $params, $client_id, $session_id, $attempt, 'json_encode_failed' );
			return;
		}

		$response = \wp_remote_post(
			\add_query_arg(
				array(
					'measurement_id' => $measurement_id,
					'api_secret'     => $api_secret,
				),
				self::ENDPOINT
			),
			array(
				'timeout'  => 5,
				'blocking' => true,
				'headers'  => array( 'Content-Type' => 'application/json' ),
				'body'     => $body,
			)
		);

		$status = \is_wp_error( $response ) ? 0 : \wp_remote_retrieve_response_code( $response );
		if ( 200 <= $status && 300 > $status ) {
			return;
		}

		$error_code = \is_wp_error( $response ) ? $response->get_error_code() : $status;
		$this->retry_or_fail( $event_name, $params, $client_id, $session_id, $attempt, $error_code );
	}

	/**
	 * @param list<mixed> $args Hook arguments.
	 */
	private function schedule( array $args, int $delay ): bool {
		if ( 0 === $delay && \function_exists( 'as_enqueue_async_action' ) ) {
			$action_id = \as_enqueue_async_action( self::HOOK, $args, self::GROUP, false, 10 );
			if ( \is_int( $action_id ) && 0 < $action_id ) {
				return true;
			}
		}

		if ( 0 < $delay && \function_exists( 'as_schedule_single_action' ) ) {
			$action_id = \as_schedule_single_action( \time() + $delay, self::HOOK, $args, self::GROUP, false, 10 );
			if ( \is_int( $action_id ) && 0 < $action_id ) {
				return true;
			}
		}

		return \wp_schedule_single_event( \time() + \max( 1, $delay ), self::HOOK, $args );
	}

	/**
	 * @param array<string, mixed> $params Event parameters.
	 * @param int|string $error_code
	 * @throws \TypeError When the contract is violated.
	 */
	private function retry_or_fail( string $event_name, array $params, string $client_id, string $session_id, int $attempt, $error_code ): void {
		if ( ! ( \is_int( $error_code ) || \is_string( $error_code ) ) ) {
			throw new \TypeError( 'Invalid type for $error_code.' );
		}
		if ( self::MAX_ATTEMPTS <= $attempt ) {
			\do_action( 'blocks_ga4_delivery_failed', $event_name, $attempt, $error_code );
			return;
		}

		$next_attempt = $attempt + 1;
		$delays       = array(
			1 => 60,
			2 => 120,
			3 => 240,
		);
		if ( ! $this->schedule( array( $event_name, $params, $client_id, $session_id, $next_attempt ), $delays[ $next_attempt ] ) ) {
			\do_action( 'blocks_ga4_delivery_failed', $event_name, $attempt, 'schedule_failed' );
		}
	}

	private function measurement_id(): string {
		$measurement_id = \strtoupper( \trim( $this->settings->get_string( self::OPTION_MEASUREMENT ) ) );
		return 1 === \preg_match( '/^G-[A-Z0-9]+$/', $measurement_id ) ? $measurement_id : '';
	}

	private function api_secret(): string {
		return \trim( $this->secret_store->get( self::OPTION_SECRET ) );
	}

	private function client_id(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.NoNonceVerification -- First-party analytics cookie, not a form submission.
		$raw = isset( $_COOKIE['_ga'] ) && \is_string( $_COOKIE['_ga'] ) ? \sanitize_text_field( \wp_unslash( $_COOKIE['_ga'] ) ) : '';
		if ( '' !== $raw ) {
			$parts = \explode( '.', $raw );
			$count = \count( $parts );
			if ( 4 <= $count ) {
				$client_id = $parts[ $count - 2 ] . '.' . $parts[ $count - 1 ];
				if ( 1 === \preg_match( '/^\d+\.\d+$/', $client_id ) ) {
					return $client_id;
				}
			}
		}

		return \sprintf( '%d.%d', \wp_rand( 100000000, 999999999 ), \time() );
	}

	private function session_id(): string {
		$measurement_id = $this->measurement_id();
		$cookie_name    = '_ga_' . \substr( $measurement_id, 2 );
		// phpcs:ignore WordPress.Security.NonceVerification.NoNonceVerification -- First-party analytics cookie, not a form submission.
		$raw = isset( $_COOKIE[ $cookie_name ] ) && \is_string( $_COOKIE[ $cookie_name ] ) ? \sanitize_text_field( \wp_unslash( $_COOKIE[ $cookie_name ] ) ) : '';
		if ( '' === $raw ) {
			return '';
		}

		$parts = \explode( '.', $raw );
		return isset( $parts[2] ) && 1 === \preg_match( '/^\d+$/', $parts[2] ) ? $parts[2] : '';
	}
}
