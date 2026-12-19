<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Transfer;

\defined( 'ABSPATH' ) || exit;

final class PropertySanitizer {

	/**
	 * @param array<mixed, mixed> $properties Imported properties.
	 * @return array<string, mixed>
	 */
	public function sanitize( array $properties ): array {
		$sanitized = array();

		foreach ( $properties as $key => $value ) {
			if ( ! \is_string( $key ) ) {
				continue;
			}

			$key = \sanitize_key( $key );

			if ( '' === $key ) {
				continue;
			}

			if ( 'form' === $key && \is_string( $value ) ) {
				$sanitized[ $key ] = \current_user_can( 'unfiltered_html' ) ? $value : \wp_kses_post( $value );
				continue;
			}

			$sanitized[ $key ] = $this->sanitize_value( $value );
		}

		return $sanitized;
	}

	/**
	 * @param mixed $value
	 * @return mixed
	 */
	private function sanitize_value( $value ) {
		if ( \is_array( $value ) ) {
			$sanitized = array();

			foreach ( $value as $key => $nested ) {
				$sanitized[ $key ] = $this->sanitize_value( $nested );
			}

			return $sanitized;
		}

		if ( null === $value ) {
			return '';
		}

		if ( \is_scalar( $value ) ) {
			return \sanitize_text_field( (string) $value );
		}

		return '';
	}
}
