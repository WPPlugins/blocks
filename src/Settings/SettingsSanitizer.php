<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Settings;

use RenzoJohnson\Blocks\LiveChat\ProviderIdValidator;
use RenzoJohnson\Blocks\Security\SecretStore;

\defined( 'ABSPATH' ) || exit;

final class SettingsSanitizer {
	private SecretStore $secrets;
	public function __construct( SecretStore $secrets ) {
		$this->secrets = $secrets;
	}

	/**
	 * @param mixed $value
	 * @return bool|int|string
	 * @throws \LogicException When the contract is violated.
	 */
	public function sanitize( SettingDefinition $setting, $value ) {
		$matched_value = $setting->sanitizer;
		if ( SanitizerType::absolute_integer() === $matched_value ) {
			return \absint( \is_scalar( $value ) ? $value : 0 );
		}
		if ( SanitizerType::bcc_list() === $matched_value ) {
			return $this->bcc_list( $value );
		}
		if ( SanitizerType::boolean() === $matched_value ) {
			return \rest_sanitize_boolean( \is_bool( $value ) || \is_int( $value ) || \is_string( $value ) ? $value : false );
		}
		if ( SanitizerType::email() === $matched_value ) {
			return \sanitize_email( \is_scalar( $value ) ? (string) $value : '' );
		}
		if ( SanitizerType::ga4_domain_list() === $matched_value ) {
			return $this->ga4_domain_list( $setting, $value );
		}
		if ( SanitizerType::ga4_measurement_id() === $matched_value ) {
			return $this->ga4_measurement_id( $setting, $value );
		}
		if ( SanitizerType::ga4_product_identifier() === $matched_value ) {
			return $this->ga4_product_identifier( $setting, $value );
		}
		if ( SanitizerType::hour() === $matched_value ) {
			return \max( 0, \min( 23, \absint( \is_scalar( $value ) ? $value : 0 ) ) );
		}
		if ( SanitizerType::login_slug() === $matched_value ) {
			return $this->login_slug( $value );
		}
		if ( SanitizerType::live_chat_crisp_id() === $matched_value ) {
			return $this->provider_id( $setting, 'crisp', $value );
		}
		if ( SanitizerType::live_chat_olark_id() === $matched_value ) {
			return $this->provider_id( $setting, 'olark', $value );
		}
		if ( SanitizerType::live_chat_tawk_id() === $matched_value ) {
			return $this->provider_id( $setting, 'tawk', $value );
		}
		if ( SanitizerType::secret() === $matched_value ) {
			return $this->secret( $setting, $value );
		}
		if ( SanitizerType::script_handle_list() === $matched_value ) {
			return $this->script_handle_list( $setting, $value );
		}
		if ( SanitizerType::text() === $matched_value ) {
			return \sanitize_text_field( \is_scalar( $value ) ? (string) $value : '' );
		}
		if ( SanitizerType::textarea() === $matched_value ) {
			return \sanitize_textarea_field( \is_scalar( $value ) ? (string) $value : '' );
		}
		if ( SanitizerType::timecheck_seconds() === $matched_value ) {
			return \max( 1, \min( 60, \absint( \is_scalar( $value ) ? $value : 0 ) ) );
		}
		if ( SanitizerType::url() === $matched_value ) {
			return \esc_url_raw( \is_scalar( $value ) ? (string) $value : '' );
		}
		throw new \LogicException( 'Unhandled settings value.' );
	}

	/**
	 * @param mixed $value
	 */
	private function script_handle_list( SettingDefinition $setting, $value ): string {
		if ( ! \is_string( $value ) ) {
			$this->validation_error( $setting, 'blocks_invalid_script_handle_list', \__( 'Enter one valid script handle per line. The previous value was preserved.', 'blocks' ) );
			return $this->previous_string( $setting );
		}

		$normalized = \str_replace( array( "\r\n", "\r" ), "\n", $value );
		$handles    = array();
		foreach ( \explode( "\n", $normalized ) as $candidate ) {
			$candidate = \trim( $candidate );
			if ( '' === $candidate ) {
				continue;
			}
			if ( 1 !== \preg_match( '/\A[a-z0-9][a-z0-9._-]{0,63}\z/', $candidate ) ) {
				$this->validation_error( $setting, 'blocks_invalid_script_handle_list', \__( 'Enter one valid script handle per line. The previous value was preserved.', 'blocks' ) );
				return $this->previous_string( $setting );
			}
			$handles[] = $candidate;
		}

		$handles = \array_values( \array_unique( $handles ) );
		if ( 50 < \count( $handles ) ) {
			$this->validation_error( $setting, 'blocks_invalid_script_handle_list', \__( 'Enter no more than 50 script handles. The previous value was preserved.', 'blocks' ) );
			return $this->previous_string( $setting );
		}

		return \implode( "\n", $handles );
	}

	/**
	 * @param mixed $value
	 */
	private function ga4_measurement_id( SettingDefinition $setting, $value ): string {
		$measurement_id = \strtoupper( \trim( \sanitize_text_field( \is_scalar( $value ) ? (string) $value : '' ) ) );
		if ( '' === $measurement_id || 1 === \preg_match( '/^G-[A-Z0-9]+$/', $measurement_id ) ) {
			return $measurement_id;
		}

		$this->validation_error( $setting, 'blocks_invalid_ga4_measurement_id', \__( 'Enter a valid GA4 Measurement ID. The previous value was preserved.', 'blocks' ) );
		return $this->previous_string( $setting );
	}

	/**
	 * @param mixed $value
	 */
	private function ga4_product_identifier( SettingDefinition $setting, $value ): string {
		$identifier = \sanitize_text_field( \is_scalar( $value ) ? (string) $value : '' );
		if ( \in_array( $identifier, array( 'product_id', 'product_sku' ), true ) ) {
			return $identifier;
		}

		$this->validation_error( $setting, 'blocks_invalid_ga4_product_identifier', \__( 'Choose a valid product identifier. The previous value was preserved.', 'blocks' ) );
		$previous = $this->previous_string( $setting );
		return \in_array( $previous, array( 'product_id', 'product_sku' ), true ) ? $previous : 'product_id';
	}

	/**
	 * @param mixed $value
	 */
	private function ga4_domain_list( SettingDefinition $setting, $value ): string {
		$input = \is_scalar( $value ) ? \trim( (string) $value ) : '';
		if ( '' === $input ) {
			return '';
		}

		$domains = array();
		foreach ( \explode( ',', $input ) as $candidate ) {
			$candidate = \strtolower( \trim( \sanitize_text_field( $candidate ) ) );
			if ( '' === $candidate ) {
				continue;
			}

			$host = \wp_parse_url( false !== \strpos( $candidate, '://' ) ? $candidate : 'https://' . $candidate, PHP_URL_HOST );
			if ( \is_string( $host ) && 1 === \preg_match( '/^([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $host ) ) {
				$domains[] = $host;
			}
		}

		$domains = \array_values( \array_unique( $domains ) );
		if ( array() !== $domains ) {
			return \implode( ', ', $domains );
		}

		$this->validation_error( $setting, 'blocks_invalid_ga4_domains', \__( 'Enter valid cross-domain hostnames. The previous value was preserved.', 'blocks' ) );
		return $this->previous_string( $setting );
	}

	private function previous_string( SettingDefinition $setting ): string {
		$previous = \get_option( $setting->option_name, '' );
		return \is_string( $previous ) ? $previous : '';
	}

	private function validation_error( SettingDefinition $setting, string $code, string $message ): void {
		\add_settings_error( $setting->option_name, $code, $message, 'error' );
	}

	/**
	 * @param mixed $value
	 */
	private function provider_id( SettingDefinition $setting, string $provider, $value ): string {
		$identifier = \sanitize_text_field( \is_scalar( $value ) ? (string) $value : '' );
		if ( '' === $identifier || ProviderIdValidator::is_valid( $provider, $identifier ) ) {
			return $identifier;
		}

		\add_settings_error(
			$setting->option_name,
			'blocks_invalid_' . $provider . '_id',
			\sprintf(
				/* translators: %s: live-chat provider name. */
				\__( 'The %s identifier is not valid. The previous value was preserved.', 'blocks' ),
				\ucfirst( $provider )
			),
			'error'
		);

		$previous = \get_option( $setting->option_name, '' );
		return \is_string( $previous ) ? $previous : '';
	}

	/**
	 * @param mixed $value
	 */
	private function bcc_list( $value ): string {
		if ( ! \is_string( $value ) ) {
			return '';
		}

		$valid = array();
		foreach ( \array_map( 'trim', \explode( ',', $value ) ) as $candidate ) {
			$email = \sanitize_email( $candidate );
			if ( '' !== $email && \is_email( $email ) ) {
				$valid[] = $email;
			}
		}

		return \implode( ', ', $valid );
	}

	/**
	 * @param mixed $value
	 */
	private function login_slug( $value ): string {
		$slug = \sanitize_title( \is_scalar( $value ) ? (string) $value : '' );
		if ( '' === $slug ) {
			return '';
		}

		if ( \in_array( $slug, array( 'wp-admin', 'wp-login.php', 'wp-signup.php', 'wp-register.php', 'login', 'admin', 'dashboard' ), true ) ) {
			\add_settings_error(
				'blocks_messages',
				'blocks_invalid_slug',
				\__( 'That login path is reserved. Please choose a different one.', 'blocks' ),
				'error'
			);

			return '';
		}

		return $slug;
	}

	/**
	 * @param mixed $value
	 */
	private function secret( SettingDefinition $setting, $value ): string {
		$clear_name = $setting->option_name . '_clear';
		$clear      = isset( $_POST[ $clear_name ] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Core Settings API verifies the options.php nonce.
			&& ( \is_scalar( $_POST[ $clear_name ] ) || \is_array( $_POST[ $clear_name ] ) ) && 1 === \absint( \wp_unslash( $_POST[ $clear_name ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Core Settings API verifies the options.php nonce.

		if ( $clear ) {
			return '';
		}

		if ( \is_string( $value ) && $this->secrets->is_encrypted( $value ) ) {
			return '' !== $this->secrets->decrypt( $setting->option_name, $value )
				? $value
				: $this->secrets->encrypted_value( $setting->option_name );
		}

		$plaintext = \is_string( $value ) ? \trim( \sanitize_text_field( $value ) ) : '';
		if ( '' === $plaintext ) {
			return $this->secrets->encrypted_value( $setting->option_name );
		}

		$encrypted = $this->secrets->encrypt( $setting->option_name, $plaintext );
		if ( \is_wp_error( $encrypted ) ) {
			\add_settings_error(
				$setting->option_name,
				'blocks_secret_encrypt_failed',
				\__( 'The secret could not be encrypted. The previous secret was preserved.', 'blocks' ),
				'error'
			);

			return $this->secrets->encrypted_value( $setting->option_name );
		}

		return $encrypted;
	}
}
