<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Compatibility;

\defined( 'ABSPATH' ) || exit;

trait ReadOnlyProperties {

	/** @return mixed
	 * @throws \Error When the contract is violated.
	 */
	public function __get( string $name ) {
		if ( ! \in_array( $name, self::READABLE_PROPERTIES, true ) ) {
			throw new \Error( 'Unknown property.' );
		}
		return $this->{$name};
	}

	/** @param mixed $value
	 * @throws \Error When the contract is violated.
	 */
	public function __set( string $name, $value ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Magic setter rejects every write.
		throw new \Error( 'Cannot modify readonly property.' );
	}

	/**
	 * @throws \Error When the contract is violated.
	 */
	public function __unset( string $name ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Magic unsetter rejects every property.
		throw new \Error( 'Cannot unset readonly property.' );
	}

	public function __isset( string $name ): bool {
		return \in_array( $name, self::READABLE_PROPERTIES, true ) && isset( $this->{$name} );
	}
}
