<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\Analytics;

\defined( 'ABSPATH' ) || exit;

final class LegacyAnalyticsMigration {
	public const SOURCE_OPTION = 'woocommerce_google_analytics_settings';
	public const MARKER_OPTION = 'blocks_ga4_legacy_settings_migrated';

	private const MISSING = '__blocks_missing__';

	/**
	 * @var array<string, string>
	 */
	private const BOOLEAN_OPTIONS = array(
		'ga_support_display_advertising'          => 'blocks_ga4_display_advertising_enabled',
		'ga_404_tracking_enabled'                 => 'blocks_ga4_404_enabled',
		'ga_linker_allow_incoming_enabled'        => 'blocks_ga4_linker_allow_incoming_enabled',
		'ga_ecommerce_tracking_enabled'           => 'blocks_ga4_purchase_enabled',
		'ga_event_tracking_enabled'               => 'blocks_ga4_add_to_cart_enabled',
		'ga_enhanced_remove_from_cart_enabled'    => 'blocks_ga4_remove_from_cart_enabled',
		'ga_enhanced_product_impression_enabled'  => 'blocks_ga4_view_item_list_enabled',
		'ga_enhanced_product_click_enabled'       => 'blocks_ga4_select_content_enabled',
		'ga_enhanced_product_detail_view_enabled' => 'blocks_ga4_view_item_enabled',
		'ga_enhanced_checkout_process_enabled'    => 'blocks_ga4_begin_checkout_enabled',
	);

	public function migrate(): void {
		if ( self::MISSING !== \get_option( self::MARKER_OPTION, self::MISSING ) ) {
			return;
		}

		$source = \get_option( self::SOURCE_OPTION, array() );
		if ( ! \is_array( $source ) || array() === $source ) {
			$this->mark_complete();
			return;
		}

		$measurement_id = $this->measurement_id( $source['ga_id'] ?? '' );
		$this->add_missing( 'blocks_ga4_measurement_id', $measurement_id );

		if ( '' !== $measurement_id && $this->is_missing( 'blocks_ga4_ecommerce_enabled' ) ) {
			\add_option( 'blocks_ga4_ecommerce_enabled', 1, '', false );
		}

		$identifier = \is_scalar( $source['ga_product_identifier'] ?? null )
			? \sanitize_text_field( (string) $source['ga_product_identifier'] )
			: '';
		$this->add_missing(
			'blocks_ga4_product_identifier',
			\in_array( $identifier, array( 'product_id', 'product_sku' ), true ) ? $identifier : ''
		);

		foreach ( self::BOOLEAN_OPTIONS as $source_key => $target_option ) {
			if ( \array_key_exists( $source_key, $source ) ) {
				$this->add_missing( $target_option, 'yes' === $source[ $source_key ] ? 1 : 0 );
			}
		}

		if ( \array_key_exists( 'ga_linker_cross_domains', $source ) ) {
			$this->add_missing( 'blocks_ga4_cross_domains', $this->domain_list( $source['ga_linker_cross_domains'] ) );
		}

		$this->mark_complete();
	}

	public function mark_fresh_install(): void {
		$this->mark_complete();
	}

	/**
	 * @param bool|int|string $value
	 * @throws \TypeError When the contract is violated.
	 */
	private function add_missing( string $option_name, $value ): void {
		if ( ! ( \is_bool( $value ) || \is_int( $value ) || \is_string( $value ) ) ) {
			throw new \TypeError( 'Invalid type for $value.' );
		}
		if ( '' !== $value && $this->is_missing( $option_name ) ) {
			\add_option( $option_name, $value, '', false );
		}
	}

	private function is_missing( string $option_name ): bool {
		return self::MISSING === \get_option( $option_name, self::MISSING );
	}

	private function mark_complete(): void {
		\add_option( self::MARKER_OPTION, 1, '', false );
	}

	/**
	 * @param mixed $value
	 */
	private function measurement_id( $value ): string {
		$measurement_id = \is_scalar( $value )
			? \strtoupper( \trim( \sanitize_text_field( (string) $value ) ) )
			: '';

		return 1 === \preg_match( '/^G-[A-Z0-9]+$/', $measurement_id ) ? $measurement_id : '';
	}

	/**
	 * @param mixed $value
	 */
	private function domain_list( $value ): string {
		if ( ! \is_scalar( $value ) ) {
			return '';
		}

		$domains = array();
		foreach ( \explode( ',', (string) $value ) as $candidate ) {
			$candidate = \strtolower( \trim( \sanitize_text_field( $candidate ) ) );
			if ( '' === $candidate ) {
				continue;
			}

			$host = \wp_parse_url( false !== \strpos( $candidate, '://' ) ? $candidate : 'https://' . $candidate, PHP_URL_HOST );
			if ( \is_string( $host ) && 1 === \preg_match( '/^([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $host ) ) {
				$domains[] = $host;
			}
		}

		return \implode( ', ', \array_values( \array_unique( $domains ) ) );
	}
}
