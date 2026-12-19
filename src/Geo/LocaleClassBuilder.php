<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Geo;

\defined( 'ABSPATH' ) || exit;

final class LocaleClassBuilder {
	/**
	 * @return string[]
	 */
	public function build( \Blocks_Geolocation_Data $location ): array {
		$classes = array(
			$location->country_lower ? 'locale-' . \sanitize_title( $location->country_lower ) : '',
			$location->country_full ? 'locale-' . \sanitize_title( $location->country_full ) : '',
			$location->state_lower ? 'state-' . \sanitize_title( $location->state_lower ) : '',
			$location->city ? 'city-' . \sanitize_title( $location->city ) : '',
		);

		return \array_values( \array_unique( \array_filter( $classes ) ) );
	}

	public function build_string( \Blocks_Geolocation_Data $location ): string {
		return \implode( ' ', $this->build( $location ) );
	}
}
