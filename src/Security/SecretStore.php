<?php

/**
 * Authenticated storage for plugin secrets.
 *
 * @package Blocks
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Security;

\defined( 'ABSPATH' ) || exit;

final class SecretStore {

	private const PREFIX     = 'blocks-secret:v1:';
	private const CIPHER     = 'aes-256-gcm';
	private const IV_LENGTH  = 12;
	private const TAG_LENGTH = 16;

	public function is_encrypted( string $value ): bool {
		return 0 === \strpos( $value, self::PREFIX );
	}

	/**
	 * @return string|\WP_Error
	 */
	public function encrypt( string $option_name, string $plaintext ) {
		if ( '' === $plaintext ) {
			return '';
		}

		if ( ! \function_exists( 'openssl_encrypt' ) ) {
			return new \WP_Error( 'blocks_secret_crypto_unavailable', \__( 'Secure encryption is unavailable on this server.', 'blocks' ) );
		}

		try {
			$iv = \random_bytes( self::IV_LENGTH );
		} catch ( \Throwable $error ) {
			return new \WP_Error( 'blocks_secret_random_failed', \__( 'Secure random generation failed.', 'blocks' ) );
		}

		$tag        = '';
		$ciphertext = \openssl_encrypt(
			$plaintext,
			self::CIPHER,
			$this->key(),
			\OPENSSL_RAW_DATA,
			$iv,
			$tag,
			$option_name,
			self::TAG_LENGTH
		);

		if ( false === $ciphertext || self::TAG_LENGTH !== \strlen( $tag ) ) {
			return new \WP_Error( 'blocks_secret_encrypt_failed', \__( 'The secret could not be encrypted.', 'blocks' ) );
		}

		// Binary ciphertext must be encoded for safe option storage.
		return self::PREFIX . \base64_encode( $iv . $tag . $ciphertext ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	public function decrypt( string $option_name, string $stored_value ): string {
		if ( ! $this->is_encrypted( $stored_value ) || ! \function_exists( 'openssl_decrypt' ) ) {
			return '';
		}

		// Decode the binary authenticated-encryption payload stored by encrypt().
		$payload = \base64_decode( \substr( $stored_value, \strlen( self::PREFIX ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		if ( ! \is_string( $payload ) || self::IV_LENGTH + self::TAG_LENGTH >= \strlen( $payload ) ) {
			return '';
		}

		$iv         = \substr( $payload, 0, self::IV_LENGTH );
		$tag        = \substr( $payload, self::IV_LENGTH, self::TAG_LENGTH );
		$ciphertext = \substr( $payload, self::IV_LENGTH + self::TAG_LENGTH );
		$plaintext  = \openssl_decrypt(
			$ciphertext,
			self::CIPHER,
			$this->key(),
			\OPENSSL_RAW_DATA,
			$iv,
			$tag,
			$option_name
		);

		return \is_string( $plaintext ) ? $plaintext : '';
	}

	public function get( string $option_name ): string {
		$stored_value = \get_option( $option_name, '' );

		return \is_string( $stored_value ) ? $this->decrypt( $option_name, $stored_value ) : '';
	}

	public function has( string $option_name ): bool {
		return '' !== $this->get( $option_name );
	}

	public function encrypted_value( string $option_name ): string {
		$stored_value = \get_option( $option_name, '' );
		if ( ! \is_string( $stored_value ) || '' === $this->decrypt( $option_name, $stored_value ) ) {
			return '';
		}

		return $stored_value;
	}

	public function migrate_option( string $option_name ): bool {
		$stored_value = \get_option( $option_name, '' );
		if ( ! \is_string( $stored_value ) || '' === $stored_value ) {
			return true;
		}

		if ( $this->is_encrypted( $stored_value ) ) {
			$normalized = $stored_value;
			for ( $depth = 0; $depth < 4; ++$depth ) {
				$decrypted = $this->decrypt( $option_name, $normalized );
				if ( '' === $decrypted ) {
					return false;
				}

				if ( ! $this->is_encrypted( $decrypted ) ) {
					return $normalized === $stored_value || \update_option( $option_name, $normalized, false );
				}

				$normalized = $decrypted;
			}

			return false;
		}

		$encrypted = $this->encrypt( $option_name, $stored_value );
		if ( \is_wp_error( $encrypted ) ) {
			return false;
		}

		return \update_option( $option_name, $encrypted, false );
	}

	private function key(): string {
		$key  = \defined( 'AUTH_KEY' ) ? (string) \constant( 'AUTH_KEY' ) : '';
		$salt = \defined( 'AUTH_SALT' ) ? (string) \constant( 'AUTH_SALT' ) : '';

		return \hash_hkdf( 'sha256', $key . $salt, 32, 'renzojohnson/blocks/secret-store/v1' );
	}
}
