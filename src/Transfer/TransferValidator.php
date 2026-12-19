<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Transfer;

\defined( 'ABSPATH' ) || exit;

final class TransferValidator {

	private PropertySanitizer $property_sanitizer;
	public const FORMAT = 1;

	public function __construct( PropertySanitizer $property_sanitizer ) {
		$this->property_sanitizer = $property_sanitizer;
	}

	/**
	 * @param array<mixed, mixed> $payload
	 * @return array{format: int, plugin: string, blocks: list<array{title: string, status: string, locale: string, properties: array<string, mixed>, categories: list<string>, tags: list<string>}>, variables: array<mixed, mixed>}|\WP_Error
	 */
	public function validate( array $payload ) {
		if (
			self::FORMAT !== ( $payload['format'] ?? null )
			|| 'blocks' !== ( $payload['plugin'] ?? null )
			|| ! isset( $payload['blocks'] )
			|| ! \is_array( $payload['blocks'] )
		) {
			return $this->invalid_file();
		}

		$blocks = array();

		foreach ( $payload['blocks'] as $index => $item ) {
			$block = $this->validate_block( $item, $index );

			if ( \is_wp_error( $block ) ) {
				return $block;
			}

			$blocks[] = $block;
		}

		$variables = $payload['variables'] ?? array();

		if ( ! \is_array( $variables ) ) {
			return $this->invalid_file();
		}

		return array(
			'format'    => self::FORMAT,
			'plugin'    => 'blocks',
			'blocks'    => $blocks,
			'variables' => $variables,
		);
	}

	/**
	 * @return array{title: string, status: string, locale: string, properties: array<string, mixed>, categories: list<string>, tags: list<string>}|\WP_Error
	 * @param mixed $item
	 * @param int|string $index
	 * @throws \TypeError When the contract is violated.
	 */
	private function validate_block( $item, $index ) {
		if ( ! ( \is_int( $index ) || \is_string( $index ) ) ) {
			throw new \TypeError( 'Invalid type for $index.' );
		}
		if ( ! \is_array( $item ) || ! isset( $item['title'] ) || ! \is_string( $item['title'] ) ) {
			return $this->invalid_block( $index );
		}

		$title = \sanitize_text_field( $item['title'] );

		if ( '' === \trim( $title ) ) {
			return $this->invalid_block( $index );
		}

		$properties = $item['properties'] ?? array();

		if ( ! \is_array( $properties ) || ! $this->is_json_value( $properties ) ) {
			return $this->invalid_block( $index );
		}

		$properties = $this->property_sanitizer->sanitize( $properties );

		$categories = $this->validate_terms( $item['categories'] ?? array(), $index );

		if ( \is_wp_error( $categories ) ) {
			return $categories;
		}

		$tags = $this->validate_terms( $item['tags'] ?? array(), $index );

		if ( \is_wp_error( $tags ) ) {
			return $tags;
		}

		$locale = '';

		if ( isset( $item['locale'] ) ) {
			if ( ! \is_string( $item['locale'] ) || ( '' !== $item['locale'] && ! \blocks_is_valid_locale( $item['locale'] ) ) ) {
				return $this->invalid_block( $index );
			}

			$locale = $item['locale'];
		}

		$status = $item['status'] ?? 'draft';

		if ( ! \is_string( $status ) || ! \in_array( $status, array( 'publish', 'draft', 'private' ), true ) ) {
			$status = 'draft';
		}

		return array(
			'title'      => $title,
			'status'     => $status,
			'locale'     => $locale,
			'properties' => $properties,
			'categories' => $categories,
			'tags'       => $tags,
		);
	}

	/**
	 * @return list<string>|\WP_Error
	 * @param mixed $terms
	 * @param int|string $index
	 * @throws \TypeError When the contract is violated.
	 */
	private function validate_terms( $terms, $index ) {
		if ( ! ( \is_int( $index ) || \is_string( $index ) ) ) {
			throw new \TypeError( 'Invalid type for $index.' );
		}
		if ( ! \is_array( $terms ) ) {
			return $this->invalid_block( $index );
		}

		$normalized = array();

		foreach ( $terms as $term ) {
			if ( ! \is_string( $term ) ) {
				return $this->invalid_block( $index );
			}

			$name = \sanitize_text_field( $term );

			if ( '' !== $name ) {
				$normalized[] = $name;
			}
		}

		return \array_values( \array_unique( $normalized ) );
	}

	/**
	 * @param mixed $value
	 */
	private function is_json_value( $value ): bool {
		if ( null === $value || \is_scalar( $value ) ) {
			return true;
		}

		if ( ! \is_array( $value ) ) {
			return false;
		}

		foreach ( $value as $nested ) {
			if ( ! $this->is_json_value( $nested ) ) {
				return false;
			}
		}

		return true;
	}

	private function invalid_file(): \WP_Error {
		return new \WP_Error( 'blocks_import_invalid', \__( 'Not a valid Blocks export file.', 'blocks' ) );
	}

	/**
	 * @param int|string $index
	 * @throws \TypeError When the contract is violated.
	 */
	private function invalid_block( $index ): \WP_Error {
		if ( ! ( \is_int( $index ) || \is_string( $index ) ) ) {
			throw new \TypeError( 'Invalid type for $index.' );
		}
		return new \WP_Error(
			'blocks_import_invalid_block',
			\sprintf(
				/* translators: %s: zero-based block index. */
				\__( 'Block at index %s is malformed.', 'blocks' ),
				(string) $index,
			),
		);
	}
}
